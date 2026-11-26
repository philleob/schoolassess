-- SchoolAssess UG 0.3.0: approved parent-to-learner account links.
-- Apply once to an existing installation. New installations receive this table from schema.sql.
CREATE TABLE IF NOT EXISTS guardian_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id BIGINT UNSIGNED NOT NULL,
    parent_user_id BIGINT UNSIGNED NOT NULL,
    learner_id BIGINT UNSIGNED NOT NULL,
    relationship VARCHAR(50) NULL,
    status ENUM('pending','approved','revoked') NOT NULL DEFAULT 'pending',
    linked_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_guardian_link (school_id,parent_user_id,learner_id),
    KEY idx_guardian_parent (school_id,parent_user_id,status),
    KEY idx_guardian_learner (school_id,learner_id,status),
    CONSTRAINT fk_gl_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    CONSTRAINT fk_gl_parent FOREIGN KEY (parent_user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_gl_learner FOREIGN KEY (learner_id) REFERENCES learners(id) ON DELETE CASCADE,
    CONSTRAINT fk_gl_linked_by FOREIGN KEY (linked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
