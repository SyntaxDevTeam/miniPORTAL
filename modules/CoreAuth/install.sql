CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    display_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NULL,
    avatar_url VARCHAR(2048) NULL,
    status ENUM('active', 'blocked', 'pending') NOT NULL DEFAULT 'pending',
    session_version BIGINT UNSIGNED NOT NULL DEFAULT 0,
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_status (status),
    INDEX idx_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE user_identities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    provider VARCHAR(32) NOT NULL,
    provider_subject VARCHAR(191) NOT NULL,
    provider_login VARCHAR(191) NULL,
    provider_email VARCHAR(254) NULL,
    email_verified TINYINT(1) NOT NULL DEFAULT 0,
    linked_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at DATETIME NULL,
    CONSTRAINT fk_user_identities_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_identities_provider_subject (provider, provider_subject),
    INDEX idx_user_identities_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE user_terms_acceptances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    terms_version VARCHAR(64) NOT NULL,
    terms_url VARCHAR(2048) NOT NULL,
    privacy_url VARCHAR(2048) NOT NULL,
    ip_hash CHAR(64) NULL,
    user_agent VARCHAR(512) NULL,
    accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_terms_acceptances_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_user_terms_acceptances_version (user_id, terms_version),
    INDEX idx_user_terms_acceptances_accepted (accepted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE auth_active_sessions (
    session_hash CHAR(64) PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_auth_active_sessions_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_auth_active_sessions_user_seen (user_id, last_seen_at),
    INDEX idx_auth_active_sessions_seen (last_seen_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE roles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(64) NOT NULL,
    label VARCHAR(120) NOT NULL,
    is_system TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE permissions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    label VARCHAR(160) NOT NULL,
    UNIQUE KEY uq_permissions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_user_roles_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE auth_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    provider VARCHAR(32) NULL,
    event_type VARCHAR(64) NOT NULL,
    result VARCHAR(32) NOT NULL,
    ip_hash CHAR(64) NULL,
    user_agent VARCHAR(512) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_auth_events_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_auth_events_user_created (user_id, created_at),
    INDEX idx_auth_events_type_created (event_type, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE auth_events_archive (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    source_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    provider VARCHAR(32) NULL,
    event_type VARCHAR(64) NOT NULL,
    result VARCHAR(32) NOT NULL,
    ip_hash CHAR(64) NULL,
    user_agent VARCHAR(512) NULL,
    created_at DATETIME NOT NULL,
    archived_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_auth_events_archive_source (source_id),
    INDEX idx_auth_events_archive_created (created_at),
    INDEX idx_auth_events_archive_archived (archived_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO roles (name, label, is_system) VALUES
    ('owner', 'Owner', 1),
    ('administrator', 'Administrator', 1),
    ('maintainer', 'Maintainer', 1),
    ('editor', 'Redaktor', 1),
    ('auditor', 'Audytor', 1),
    ('support', 'Support', 1),
    ('user', 'Użytkownik', 1);

INSERT INTO permissions (name, label) VALUES
    ('*', 'Pełny dostęp właściciela'),
    ('admin.access', 'Dostęp do panelu'),
    ('pages.view', 'Podgląd stron'),
    ('pages.create', 'Tworzenie stron'),
    ('pages.edit', 'Edycja stron'),
    ('pages.delete', 'Usuwanie stron'),
    ('pages.publish', 'Publikowanie stron'),
    ('articles.view', 'Podgląd artykułów'),
    ('articles.create', 'Tworzenie artykułów'),
    ('articles.edit', 'Edycja artykułów'),
    ('articles.delete', 'Usuwanie artykułów'),
    ('articles.publish', 'Publikowanie artykułów'),
    ('users.view', 'Podgląd użytkowników'),
    ('users.manage', 'Zarządzanie użytkownikami'),
    ('roles.view', 'Podgląd ról i uprawnień'),
    ('roles.manage', 'Zarządzanie rolami i uprawnieniami'),
    ('logs.view', 'Podgląd dziennika zdarzeń'),
    ('modules.view', 'Podgląd modułów'),
    ('modules.install', 'Instalacja modułów'),
    ('modules.toggle', 'Aktywacja modułów'),
    ('modules.remove', 'Usuwanie modułów'),
    ('database.view', 'Podgląd struktury bazy danych'),
    ('settings.manage', 'Zarządzanie ustawieniami');

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
JOIN permissions ON permissions.name = '*'
WHERE roles.name = 'owner';

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
CROSS JOIN permissions
WHERE roles.name = 'administrator' AND permissions.name <> '*';

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
JOIN permissions ON permissions.name IN (
    'admin.access',
    'pages.view',
    'pages.create',
    'pages.edit',
    'pages.publish',
    'articles.view',
    'articles.create',
    'articles.edit',
    'articles.publish'
)
WHERE roles.name = 'editor';

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
JOIN permissions ON permissions.name IN (
    'admin.access', 'users.view', 'users.manage', 'roles.view', 'logs.view',
    'modules.view', 'modules.toggle', 'database.view', 'settings.manage'
)
WHERE roles.name = 'maintainer';

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
JOIN permissions ON permissions.name IN (
    'admin.access', 'pages.view', 'articles.view', 'users.view', 'roles.view',
    'logs.view', 'modules.view', 'database.view'
)
WHERE roles.name = 'auditor';

INSERT INTO role_permissions (role_id, permission_id)
SELECT roles.id, permissions.id
FROM roles
JOIN permissions ON permissions.name IN (
    'admin.access', 'pages.view', 'articles.view', 'users.view'
)
WHERE roles.name = 'support';

CREATE TABLE IF NOT EXISTS auth_remember_tokens (
    selector CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    validator_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    session_version BIGINT UNSIGNED NOT NULL,
    expires_at BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    identity_confirmed_at BIGINT UNSIGNED NOT NULL DEFAULT 0,
    KEY idx_auth_remember_user (user_id),
    KEY idx_auth_remember_expiry (expires_at),
    CONSTRAINT fk_auth_remember_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
