-- PostgreSQL initialization script for IntelliReview

-- Create extensions if not exists
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pg_trgm";

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_repositories_user_id ON repositories(user_id);
CREATE INDEX IF NOT EXISTS idx_repositories_provider ON repositories(provider);
CREATE INDEX IF NOT EXISTS idx_repositories_active ON repositories(is_active);

CREATE INDEX IF NOT EXISTS idx_reviews_repository_id ON reviews(repository_id);
CREATE INDEX IF NOT EXISTS idx_reviews_status ON reviews(status);
CREATE INDEX IF NOT EXISTS idx_reviews_result ON reviews(overall_result);
CREATE INDEX IF NOT EXISTS idx_reviews_created_at ON reviews(created_at);

CREATE INDEX IF NOT EXISTS idx_findings_review_id ON findings(review_id);
CREATE INDEX IF NOT EXISTS idx_findings_severity ON findings(severity);
CREATE INDEX IF NOT EXISTS idx_findings_rule_code ON findings(rule_code);
CREATE INDEX IF NOT EXISTS idx_findings_file_path ON findings(file_path);

CREATE INDEX IF NOT EXISTS idx_oauth_tokens_user_id ON oauth_tokens(user_id);
CREATE INDEX IF NOT EXISTS idx_oauth_tokens_provider ON oauth_tokens(provider);

-- Create full-text search indexes
CREATE INDEX IF NOT EXISTS idx_repositories_fulltext ON repositories USING gin(full_name gin_trgm_ops);
CREATE INDEX IF NOT EXISTS idx_findings_message_fulltext ON findings USING gin(message gin_trgm_ops);

-- Grant permissions
GRANT ALL PRIVILEGES ON ALL TABLES IN SCHEMA public TO postgres;
GRANT ALL PRIVILEGES ON ALL SEQUENCES IN SCHEMA public TO postgres;