-- Preserve existing journal entries while adopting the AuditLog table name.
ALTER TABLE journal_actions RENAME TO AuditLog;
CREATE INDEX IF NOT EXISTS idx_auditlog_date ON AuditLog(cree_le);
CREATE INDEX IF NOT EXISTS idx_auditlog_action ON AuditLog(action);
CREATE INDEX IF NOT EXISTS idx_auditlog_user ON AuditLog(id_utilisateur);
