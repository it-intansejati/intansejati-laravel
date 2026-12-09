# 21. Schema Technical Design Proposal

## Status
- Baseline: exactly 32 tables.
- Target: MariaDB 10.11 + InnoDB.
- Status proposal: **NEEDS USER DECISIONS** for business/retention details.
- No migration or source code is created by this document.

## 1. Evidence and references

Source evidence:
- 18-complete-database-schema-specification.md lines 7-16: MariaDB 10.11, utf8mb4, BIGINT UNSIGNED, 32-table baseline.
- 18-complete-database-schema-specification.md lines 545-560: media path/stored_name ambiguity.
- 18-complete-database-schema-specification.md lines 568-670: RFQ, item, attachment, activity structure.
- 18-complete-database-schema-specification.md lines 807-897: FK/unique/composite/soft-delete summary.
- 19-schema-specification-correction.md lines 8-74: URL/media/pivot findings.
- 19-schema-specification-correction.md lines 110-203: soft-delete and IP policy.
- 19-schema-specification-correction.md lines 256-304: RFQ/attachment/activity lifecycle.
- 20-schema-finalization-decision-register.md lines 30-74: critical findings.
- 20-schema-finalization-decision-register.md lines 262-276: RFQ and audit FK matrix.
- 20-schema-finalization-decision-register.md lines 278-307: open decisions and readiness.

---

## 2. Collation and MariaDB index consistency

### Collation
Recommendation:
- Database/table: `utf8mb4_unicode_ci`.
- Keep this same on VARCHAR/CHAR/TEXT columns unless a binary case-sensitive ID is required.
- Slugs and permission names should be canonical lowercase and validated in application code.
- Do not use binary collation only for one table, because cross-table comparison and joins become inconsistent.

### Index key length
MariaDB 10.11 InnoDB uses a maximum key length of 3072 bytes; utf8mb4 is up to 4 bytes per character.
- `VARCHAR(191)` is 764 bytes and safe for common indexes.
- `VARCHAR(255)` can be indexed, but should not be used for compound payload-style indexes.
- `VARCHAR(2048)` is 8192 bytes in utf8mb4 and must not be a full unique index.
- TEXT/LONGTEXT must never be unique.
- Use fixed-length hashes for URL/path lookup uniqueness.
- Index names should be short and under 64 characters.

Recommended index naming:
- `PRIMARY` internal.
- `uq_<table>_<column(s)>`.
- `idx_<table>_<column(s)>`.
- `fk_<table>_<referenced_table>`.

Examples:
- `uq_redirects_old_url_hash_method`
- `uq_media_stored_name`
- `uq_permissions_name`
- `idx_rfq_status_assigned`
- `idx_rfq_activity_rfq_created`

---

## 3. URL and redirect design

### 3.1. Stored values
Redirect table:
- `old_url`: VARCHAR(2048), NOT NULL, original normalized/validated URL.
- `old_url_hash`: BINARY(32), NOT NULL.
- `new_url`: VARCHAR(2048), NOT NULL.
- `new_url_hash`: BINARY(32), OPTIONAL/PROPOSED only if lookup uniqueness is required.
- `method`: VARCHAR(10), NOT NULL, default `GET`.

SEO canonical:
- `canonical_url`: VARCHAR(2048), NULLABLE.
- `canonical_url_hash`: BINARY(32), NULLABLE, only if canonical uniqueness/lookup is required.

Menu url:
- `url`: VARCHAR(2048), NOT NULL? if external/internal URL support is required.
- No full unique index.
- Add URL hash only if menu route uniqueness becomes a requirement.

RFQ source_url/contact source_url:
- Store normalized value in VARCHAR(2048).
- No full unique index.
- Optional source URL hash for duplicate detection.

### 3.2. URL normalization
Recommended normalization:
- Trim whitespace.
- Convert scheme and host to lowercase.
- Remove default ports.
- Keep path case.
- Collapse repeated path separators.
- Remove fragment for HTTP redirects.
- Keep query parameters for full URL redirects only if required.
- Decode/revalidate percent encoding before hashing.
- Store original display URL separately from normalized key value.

### 3.3. Hash strategy
- Use SHA-256 over normalized UTF-8 bytes.
- Store raw 32 bytes in BINARY(32).
- Hash collision handling:
  - Query by hash.
  - Compare normalized original URL full value on hash match.
  - If hash and full value both match, same redirect.
  - If hash matches but full URL differs, treat as collision incident and reject insert until resolved.
- A hash does not replace validation of the original URL.

### 3.4. Redirect uniqueness
Recommended default:
- UNIQUE `(old_url_hash, method)`.
- `old_url` remains not indexed fully.
- Use method only if redirects must distinguish GET/HEAD/other methods.
- If method is not an actual requirement, omit method uniqueness and use unique `old_url_hash` only.

Canonical URL:
- No full UNIQUE canonical_url.
- Optional unique `(seoable_type, seoable_id)` remains the primary SEO uniqueness.

---

## 4. Media technical design

### 4.1. media table
Recommended final columns:
- id BIGINT UNSIGNED PK.
- disk VARCHAR(32) NOT NULL.
- stored_name VARCHAR(255) NOT NULL UNIQUE.
- path VARCHAR(2048) NOT NULL without full unique index.
- original_name VARCHAR(255) NOT NULL.
- mime_type VARCHAR(191) NOT NULL.
- size_bytes BIGINT UNSIGNED NOT NULL.
- checksum VARCHAR(128) NULL.
- alt_text VARCHAR(255) NULL.
- caption VARCHAR(500) NULL.
- width INTEGER UNSIGNED NULL.
- height INTEGER UNSIGNED NULL.
- uploaded_by BIGINT UNSIGNED NULL FK to users with SET NULL.
- timestamps and optional soft delete.

### 4.2. Unique strategy
- `stored_name` is the primary uniqueness identifier.
- Generate stored_name cryptographically random.
- On collision, generate a new stored_name and retry insert without changing original_name.
- Do not UNIQUE `disk + path` as 2048 UTF8 full key.
- `path_hash` is not required unless query/delete reconciliation needs a full disk/path lookup. In that case add `path_hash BINARY(32) NULL` and unique `(disk,path_hash)` only if collision handling is implemented.
- No full unique index on path.

### 4.3. Private/public distinction
- Public media: public disk with signed download only if explicitly required.
- RFQ attachment: private disk, not the public media table identity if the architecture keeps private metadata isolated.
- A private attachment should use its own stored_name and disk_path, not expose public media paths.

### 4.4. Media deletion lifecycle
- Do not delete media used by product_images, gallery_items, manufacturing_item_media, or seo_metadata OG media.
- FK RESTRICT or application-level reference check.
- For delete: mark pending, remove file, reconcile DB record, then delete metadata after all relations are cleared.

---

## 5. Permission and slug technical design

### permissions table
- `permissions.name`: VARCHAR(191) NOT NULL, label/identifier for application check.
- `permissions.slug`: VARCHAR(191) NOT NULL UNIQUE, stable technical identifier.
- Keep slug and name separated.
- Do not add a duplicate unique on name if name is not used as technical identifier. If 18 already specifies both unique name and slug, the technical recommendation is to keep name unique only until a migration review proves separate name uniqueness is required.

### Soft-deleted slug
- Slug is reserved while deleted.
- Unique slug stays enforced.
- Restore checks same slug availability and rejects conflict.
- Conflict response: clear validation message or explicit rename workflow.
- No partial unique slug strategy is needed unless product owner approves it.

---

## 6. RFQ numbering algorithm

### 6.1. Format
- `rfq_number` format: `RFQ-YYYY-{id padded 6}`.
- ID is global MariaDB AUTO_INCREMENT and never reset.
- Year is based on server/database timestamp for the submitted RFQ.

Example:
- ID 154 in 2026: RFQ-2026-000154.
- ID 156 in 2027: RFQ-2027-000156.

### 6.2. Schema recommendation
- `rfq_number VARCHAR(32) NULL UNIQUE` in insert lifecycle to allow transaction sequence, or use a temporary unique token strategy.
- Final row must become NOT NULL and final format before commit.
- More robust schema choice: keep `rfq_number VARCHAR(32) NOT NULL` and insert a temporary unique value after AUTO_INCREMENT ID is known.

Recommended implementation:
1. Begin DB transaction.
2. Insert RFQ header with a temporary unique value based on transaction/ID if schema NOT NULL.
3. Read generated ID.
4. Generate final number with year and minimum 6-digit padding.
5. Update same RFQ row.
6. Insert RFQ items and initial activity.
7. Commit transaction.

Alternative:
- Schema allows rfq_number NULL temporarily and application sets final value in the same transaction. This requires final invariant before commit and should be enforced in service tests.

Recommended convention: keep NOT NULL and temporary token approach for stronger DB invariant.

### 6.3. Concurrency
- ID comes from MariaDB AUTO_INCREMENT atomically.
- Unique rfq_number is DB backstop.
- Do not calculate via MAX(id)+1.
- Do not use a yearly counter table.
- After update collision: rollback transaction and retry only if the collision is known and no partial business record remains.
- Because ID is global, ID gaps from failed transactions are valid.

### 6.4. Final invariant
- Final committed RFQ row cannot have empty, temporary, or NULL rfq_number.
- Temporary value never becomes externally visible because transaction is not committed.

---

## 7. RFQ attachment purge state

### 7.1. State list
- `retained`: file exists and normal access/download is allowed if permission/scope passes.
- `pending_purge`: purge eligibility met, file waiting for deletion.
- `purge_failed`: file deletion failed; DB row remains.
- `file_deleted_record_pending`: file is confirmed deleted, DB record remains for reconciliation/audit.
- `purged`: file deleted and metadata/record handling completed according retention policy.

### 7.2. Storage and DB relation
- `rfq_attachments.rfq_id`: RESTRICT.
- `rfq_attachments.uploaded_by`: SET NULL.
- Attachment file and database record are separate resources.
- If file deletion fails, keep database row and retry state.
- If DB record deletion fails after file deletion, keep file_deleted_record_pending state and retry DB reconciliation.
- No atomic filesystem/database transaction is claimed.

### 7.3. Purge process
1. Verify retention eligibility.
2. Verify no active process/user requires attachment.
3. Mark pending_purge.
4. Delete private file.
5. If success, mark file_deleted_record_pending.
6. Remove or retain metadata according retention policy.
7. Delete rfq_attachment row explicitly if policy allows.
8. Delete/keep rfq_activities according separate retention.
9. Delete rfq_items explicitly.
10. Delete RFQ only after RESTRICT children are handled.
11. Write purge audit record.

### 7.4. Retention
- RFQ retention, attachment retention, and activity retention are separate OPEN decisions.
- No numeric period is proposed in this document.

## 8. Foreign key registry

Every FK uses BIGINT UNSIGNED and same signed/unsigned type. ON UPDATE recommended CASCADE for identifiers, with ON DELETE as below.

| Source table | Source column | Referenced table | Referenced column | Nullable | ON DELETE | Reason |
|---|---|---|---|---|---|---|
| role_user | role_id | roles | id | NO | CASCADE | Pivot data |
| role_user | user_id | users | id | NO | CASCADE | Pivot data |
| permission_role | permission_id | permissions | id | CASCADE | CASCADE | Pivot data |
| permission_role | role_id | roles | id | NO | CASCADE | Pivot data |
| pages | featured_media_id | media | id | YES | SET NULL | Optional cover |
| pages | created_by | users | id | YES | SET NULL | Preserve history |
| pages | updated_by | users | id | YES | SET NULL | Preserve history |
| menu_items | menu_id | menus | id | NO | CASCADE | Child menu item |
| menu_items | parent_id | menu_items | id | YES | SET NULL | Hierarchy |
| menu_items | page_id | pages | id | YES | SET NULL | Optional internal target |
| product_categories | parent_id | product_categories | id | YES | SET NULL | Hierarchy |
| product_categories | featured_media_id | media | id | YES | SET NULL | Optional cover |
| products | featured_media_id | media | id | YES | SET NULL | Optional cover |
| products | created_by | users | id | YES | SET NULL | Audit |
| products | updated_by | users | id | YES | SET NULL | Audit |
| product_category_product | product_id | products | id | NO | CASCADE | Pivot |
| product_category_product | category_id | product_categories | id | NO | CASCADE | Pivot |
| product_images | product_id | products | id | NO | CASCADE | Product-owned relation |
| product_images | media_id | media | id | NO | RESTRICT | Media cannot be deleted in use |
| product_specifications | product_id | products | id | NO | CASCADE | Product-owned child |
| manufacturing_sections | featured_media_id | media | id | YES | SET NULL | Optional cover |
| manufacturing_items | section_id | manufacturing_sections | id | NO | CASCADE | Child of section |
| manufacturing_item_media | manufacturing_item_id | manufacturing_items | id | NO | CASCADE | Pivot |
| manufacturing_item_media | media_id | media | id | NO | RESTRICT | Media cannot be deleted in use |
| articles | category_id | article_categories | id | NO | RESTRICT | Category retained or archived |
| articles | author_id | users | id | YES | SET NULL | Preserve article if author deleted |
| articles | featured_media_id | media | id | YES | SET NULL | Optional cover |
| article_tag | article_id | articles | id | NO | CASCADE | Pivot |
| article_tag | tag_id | article_tags | id | NO | CASCADE | Pivot |
| galleries | cover_media_id | media | id | YES | SET NULL | Optional cover |
| gallery_items | gallery_id | galleries | id | NO | CASCADE | Child item |
| gallery_items | media_id | media | id | NO | RESTRICT | Media in use |
| media | uploaded_by | users | id | YES | SET NULL | Audit actor |
| rfqs | assigned_user_id | users | id | YES | SET NULL | Optional PIC |
| rfq_items | rfq_id | rfqs | id | NO | RESTRICT | Purge controlled |
| rfq_items | product_id | products | id | YES | SET NULL | Snapshot retained |
| rfq_attachments | rfq_id | rfqs | id | NO | RESTRICT | Purge controlled |
| rfq_attachments | uploaded_by | users | id | YES | SET NULL | Audit actor |
| rfq_activities | rfq_id | rfqs | id | NO | RESTRICT | Audit retained |
| rfq_activities | user_id | users | id | YES | SET NULL | Audit actor |
| contact_messages | handled_by | users | id | YES | SET NULL | Optional PIC |
| seo_metadata | og_image_id | media | id | YES | SET NULL | Optional OG media |
| settings | updated_by | users | id | YES | SET NULL | Audit actor |
| activity_logs | causer_id | users | id | YES | SET NULL | Audit actor |

Polymorphic relations:
- seo_metadata.seoable_type + seoable_id: no physical FK.
- activity_logs.subject_type + subject_id: no physical FK.

## 9. Pivot key convention

For murni pivot tables:
- role_user: composite `(role_id,user_id)` primary key.
- permission_role: composite `(permission_id,role_id)` primary key.
- product_category_product: composite `(product_id,category_id)` primary key.
- manufacturing_item_media: composite `(manufacturing_item_id,media_id)` primary key.
- article_tag: composite `(article_id,tag_id)` primary key.

For ordered/metadata relation:
- product_images: surrogate id plus unique `(product_id,media_id)`.
- gallery_items: surrogate id plus unique `(gallery_id,media_id)`.

Do not add both composite primary and identical unique pair.

## 10. Soft-delete matrix

| Table | Status | Reason |
|---|---|---|
| users | OPEN DECISION | Email uniqueness, restoration, historical FK |
| roles | CONFIRMED NO | Permission history should remain explicit |
| permissions | CONFIRMED NO | Audit and rollback depend on stable records |
| role_user | CONFIRMED NO | Pivot |
| permission_role | CONFIRMED NO | Pivot |
| pages | OPEN DECISION/PROPOSED | Slug reserved and publication lifecycle |
| menus | OPEN DECISION/PROPOSED | Slug reserved |
| menu_items | CONFIRMED NO | Child hierarchy |
| product_categories | OPEN DECISION/PROPOSED | Slug/retention |
| products | OPEN DECISION/PROPOSED | SKU/slug/snapshot |
| product_category_product | CONFIRMED NO | Pivot |
| product_images | CONFIRMED NO | Relation can be deleted explicitly |
| product_specifications | CONFIRMED NO | Child data lifecycle |
| manufacturing_sections/items | OPEN DECISION/PROPOSED | Content lifecycle |
| manufacturing_item_media | CONFIRMED NO | Pivot |
| articles/categories/tags | OPEN DECISION/PROPOSED | Slug/history |
| article_tag | CONFIRMED NO | Pivot |
| galleries | OPEN DECISION/PROPOSED | Album lifecycle |
| gallery_items | CONFIRMED NO | Child relation |
| media | OPEN DECISION/PROPOSED | Existing refs and private/public lifecycle |
| rfqs | CONFIRMED NO normal CRUD | Controlled purge |
| rfq_items | CONFIRMED NO | Controlled purge |
| rfq_attachments | CONFIRMED NO | Controlled purge |
| rfq_activities | CONFIRMED NO | Append-only/retention |
| contact_messages | OPEN DECISION/PROPOSED | Retention/status |
| seo_metadata | OPEN DECISION/PROPOSED | Target lifecycle |
| redirects | OPEN DECISION/PROPOSED | URL lifecycle |
| settings | CONFIRMED NO | Audit changes separately |
| activity_logs | CONFIRMED NO | Append-only/retention |

Soft-deleted slugs remain reserved.
Restore checks exact slug conflict.
Email unique behavior for users requires separate decision.

## 11. IP policy

### rfqs
Recommendation: HMAC-SHA-256.
- Store `ip_hash BINARY(32)`.
- Normalize IP string before HMAC.
- Secret key is outside source and .env? The 20 register says credential policy. Use application secret/key manager.
- Key rotation: store key ID if used, support dual-key verification during rotation.
- Do not index raw IP.

### contact_messages
Recommendation: HMAC-SHA-256.
- Store `ip_hash BINARY(32)`.
- Same key policy and normalization as RFQ, or separate application keys.
- No plaintext IP.

### activity_logs
Recommendation: masked IP or no IP.
- If audit requires approximate IP, store `ip_address_masked VARCHAR(45)`.
- Never store full plaintext by default.
- HMAC is also valid if unique correlation is required, but masked IP is more suitable for audit readability.

Key management:
- Secret outside source code and migrations.
- Rotate keys without changing historical hashes unexpectedly.
- Use verification with previous key only during rotation window.

## 12. MariaDB technical detail

### Collation
Recommend `utf8mb4_unicode_ci` until a business requirement proves otherwise.
Apply consistently to all tables and VARCHAR/CHAR unique fields.

### JSON
- MariaDB stores JSON as aliased LONGTEXT with validation.
- Use for specifications_snapshot, settings value, activity properties, and SEO payload only if needed.
- Do not use JSON for product specs requiring relational filters.

### CHECK
- rfq_items.quantity DECIMAL(18,3) > 0.
- Redirect status code allowed set: 301/302/410 may be CHECK or application validation.
- Boolean fields: TINYINT(1) or application cast.

### Timestamp
- created_at NOT NULL DEFAULT CURRENT_TIMESTAMP.
- updated_at NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP.
- deleted_at NULL.
- Timestamps should use consistent timezone strategy, preferably UTC at DB/application boundary.

### Nullability
- FK optional if policy says SET NULL.
- Audit actors null if user deleted.
- RFQ assigned_user_id null before assignment.
- Snapshot product name required even if product deleted.

### Index name length
- Keep names under 64 chars.
- Prefix `uq_`, `idx_`, `fk_`.
- Avoid repeating full table names in every index name.

## 13. Open business decisions

1. Numeric retention for RFQ.
2. Numeric retention for attachment.
3. Numeric retention for rfq_activities.
4. Attachment max size.
5. Allowed MIME list.
6. SKU uniqueness in products.
7. Product category hierarchy vs one/many category.
8. Article category one vs many.
9. Page revisions in MVP.
10. Exact settings key list and encryption policy.
11. Administrator granular users/roles permissions.
12. Sales attachment/export final permission, although current final decision says no default.
13. Exact menu locations.
14. Contact message retention/status workflow.
15. Manufacturing exact fields.
16. Email identity and soft-delete policy.

## 14. Open technical design

1. Final MariaDB collation.
2. URL normalization and hash collision handling.
3. Media path_hash need, collision, and stored_name collision.
4. Pivot primary/unique convention.
5. Users soft delete and email reservation.
6. Soft delete matrix implementation.
7. IP hash key and rotation.
8. RFQ temporary rfq_number strategy under transaction.
9. Purge state storage and retry/reconciliation metadata.
10. Attachment private storage implementation.
11. Activity-log append-only enforcement.
12. Index names and InnoDB key limit validation.

## 15. Final status

**Recommended status: READY FOR USER DECISIONS**.

Rationale:
- Core RFQ, RBAC, 32-table baseline, FK restrict decisions, and global sequence are sufficiently proposed.
- Technical details for URL/hash, media, pivot, IP, purge, and soft delete are now documented.
- No migration should be created until open business decisions and soft-delete/collation/attachment details are approved.

The next step is user review of open decisions, then a final schema migration specification and migration implementation approval.
