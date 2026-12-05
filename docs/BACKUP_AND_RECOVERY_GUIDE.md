# Backup, Disaster Recovery & Session Recovery Guide
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Last Verified:** 2026-12-05 (`cyberlab:backup --label=qa_verify` + `cyberlab:verify-restore`: `PRAGMA integrity_check=ok | users=6 | laboratories=46`)

---

## 1. Automated Backup Procedure

### A. Built-In Offline Artisan Backup (SQLite & Logical JSON Snapshot)
Run scheduled daily (and before every deployment/migration):
```bash
php artisan cyberlab:backup --label=daily
```
This writes an immutable snapshot under `storage/app/private/backups/<YYYYMMDD_HHMMSS>_<label>/` containing:
- `database.sqlite` (when running file-backed SQLite)
- `logical_dump.json` (portable JSON snapshot of all 20 critical authoritative tables)
- `manifest.json` (SHA-256 checksums, byte counts, and table row counts)
- Append-only audit entry `system.backup.created` in `activity_audit_logs`.

### B. MySQL 8 Production Backup (Hostinger / Linux LAN)
```bash
mysqldump --single-transaction --routines --triggers -u "$DB_USERNAME" -p "$DB_DATABASE" \
  | gzip > /secure-backups/greg_cyberlab_$(date +%Y%m%d_%H%M%S).sql.gz
tar -czf /secure-backups/storage_private_$(date +%Y%m%d_%H%M%S).tar.gz storage/app/private
sha256sum /secure-backups/*$(date +%Y%m%d)* > /secure-backups/checksums_$(date +%Y%m%d).sha256
```

---

## 2. Verified Separate-Environment Restoration Procedure
Always test backups in an **isolated separate test environment** — never overwrite production directly without verifying integrity first!

### Automated Isolated Restore Verification Command
```bash
php artisan cyberlab:verify-restore <BACKUP_DIR_NAME>
```
**Observed Verification Result (2026-12-05):**
- Backup ID: `20261205_124500_qa_verify`
- SHA-256 Manifest Verification: **PASS**
- Isolated Temporary SQLite Restore (`PRAGMA integrity_check`): **`ok`**
- Verified Core Counts: `users=6 | laboratories=46`

### MySQL Separate Staging Restore Drill
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS greg_cyberlab_restore_test;"
gunzip -c /secure-backups/greg_cyberlab_YYYYMMDD.sql.gz | mysql -u root -p greg_cyberlab_restore_test
mysql -u root -p greg_cyberlab_restore_test -e "SELECT COUNT(*) AS users FROM users; SELECT COUNT(*) AS labs FROM laboratories;"
```

---

## 3. Data-Retention & Audited Evidence Deletion Policy
- Configure retention period via `system_settings` (`data_retention_days`, default `365`, minimum `30`).
- Preview eligible rejected drafts safely:
  ```bash
  php artisan cyberlab:prune-retention --dry-run
  ```
- Execute audited pruning (strictly preserves all `approved` evidence records and logs every deleted UID to `activity_audit_logs`):
  ```bash
  php artisan cyberlab:prune-retention
  ```

---

## 4. Recovery Procedures for Interrupted Examinations & Practical Sessions

### A. Interrupted CBT / Hybrid Examination Attempt
1. **Automatic Response Preservation:** Every answer selection, text blur, or CyberChef step is persisted server-side via idempotent `POST /exams/attempts/{attempt}/autosave`.
2. **Candidate Reconnection:** Candidate logs back in, opens **Examination Centre → Examination Dashboard**, and clicks **Resume Active Attempt**. The exact deterministic question order (`seed_token`) and all autosaved answers are restored automatically.
3. **Audited Time Extension (Power/LAN Outage):** Invigilator opens **Examination Centre → Live Examination Monitor** (`/exams/monitor`), selects the candidate's attempt, logs an incident (`connection_drop` or `workstation_fault`), and grants authorized **Audited Extra Minutes** (0–90). This updates `server_expires_at` and records an immutable entry in `exam_incidents` and `exam_audit_events`.

### B. Interrupted Practical Laboratory / CyberChef / Virtual SOC Session
1. **Practical Labs & CyberChef:** `workspace_states` and `cyberchef_recipe_versions` persist snapshots on every state save/recipe execution. Trainees click **Resume Practical Session** from the Trainee Dashboard (or relaunch the same lab) to resume their active `in_progress` session without losing work.
2. **Virtual SOC Sessions:** All triaged alerts, correlated incident timelines, SHA-256 evidence cards, and per-session `asset_states_json` persist immediately in the database. Reopening **Virtual SOC → Investigation Workspace** restores the exact session state.
