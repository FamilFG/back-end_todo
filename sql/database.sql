SET NAMES utf8mb4;
SET time_zone = '+00:00';

DROP TABLE IF EXISTS task_tags;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS statuses;
DROP TABLE IF EXISTS priorities;
DROP TABLE IF EXISTS categories;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    color VARCHAR(20) NOT NULL DEFAULT '#3b82f6'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE priorities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    level TINYINT NOT NULL UNIQUE,
    color VARCHAR(20) NOT NULL DEFAULT '#64748b'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE statuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    color VARCHAR(20) NOT NULL DEFAULT '#64748b'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    category_id INT NOT NULL,
    priority_id INT NOT NULL,
    status_id INT NOT NULL,
    due_date DATE NULL,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_tasks_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tasks_priority
        FOREIGN KEY (priority_id) REFERENCES priorities(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_tasks_status
        FOREIGN KEY (status_id) REFERENCES statuses(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_tasks_due_date (due_date),
    INDEX idx_tasks_created_at (created_at),
    INDEX idx_tasks_archived (is_archived)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE,
    color VARCHAR(20) NOT NULL DEFAULT '#6366f1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE task_tags (
    task_id INT NOT NULL,
    tag_id INT NOT NULL,
    PRIMARY KEY (task_id, tag_id),
    CONSTRAINT fk_task_tags_task
        FOREIGN KEY (task_id) REFERENCES tasks(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_task_tags_tag
        FOREIGN KEY (tag_id) REFERENCES tags(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (id, name, color) VALUES
    (1, 'Studies',  '#2563eb'),
    (2, 'Work',     '#7c3aed'),
    (3, 'Shopping', '#ea580c'),
    (4, 'Home',     '#0d9488'),
    (5, 'Personal', '#db2777');

INSERT INTO priorities (id, name, level, color) VALUES
    (1, 'Low',    1, '#16a34a'),
    (2, 'Medium', 2, '#d97706'),
    (3, 'High',   3, '#dc2626');

INSERT INTO statuses (id, name, color) VALUES
    (1, 'Pending',     '#64748b'),
    (2, 'In Progress', '#2563eb'),
    (3, 'Completed',   '#16a34a'),
    (4, 'Cancelled',   '#9ca3af');

INSERT INTO tags (id, name, color) VALUES
    (1, 'Urgent',  '#dc2626'),
    (2, 'Exam',    '#2563eb'),
    (3, 'Project', '#7c3aed'),
    (4, 'Errand',  '#ea580c'),
    (5, 'Meeting', '#0891b2'),
    (6, 'Reading', '#16a34a');

INSERT INTO tasks (id, title, description, category_id, priority_id, status_id, due_date, is_archived, created_at, updated_at) VALUES
    (1, 'Design database ER diagram',
        'Draw entities, primary keys, foreign keys, and the many-to-many junction table.',
        1, 3, 3, DATE_SUB(CURDATE(), INTERVAL 55 DAY), 0,
        DATE_SUB(NOW(), INTERVAL 65 DAY), DATE_SUB(NOW(), INTERVAL 56 DAY)),
    (2, 'Fix kitchen cabinet hinge',
        'Tighten loose screws and align the cabinet door.',
        4, 1, 3, DATE_SUB(CURDATE(), INTERVAL 28 DAY), 0,
        DATE_SUB(NOW(), INTERVAL 36 DAY), DATE_SUB(NOW(), INTERVAL 29 DAY)),
    (3, 'Cancel unused music trial',
        'Decided not to keep the subscription after the test month.',
        5, 1, 4, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 0,
        DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 21 DAY)),
    (4, 'Submit PHP PDO lab report',
        'Finalize prepared statements documentation and check screenshots.',
        1, 3, 1, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 0,
        DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
    (5, 'Prepare weekly team summary',
        'List finished endpoints and open questions for the meeting.',
        2, 2, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), 0,
        DATE_SUB(NOW(), INTERVAL 6 DAY), NOW()),
    (6, 'Buy groceries for the week',
        'Milk, eggs, pasta, vegetables, and fruit.',
        3, 2, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), 0,
        DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
    (7, 'Archive old HTML prototype',
        'Previous localStorage To-Do app kept for reference only.',
        1, 1, 3, DATE_SUB(CURDATE(), INTERVAL 60 DAY), 1,
        DATE_SUB(NOW(), INTERVAL 70 DAY), DATE_SUB(NOW(), INTERVAL 60 DAY));

INSERT INTO task_tags (task_id, tag_id) VALUES
    (1, 3), (1, 2),
    (2, 4),
    (3, 4),
    (4, 1), (4, 3),
    (5, 5), (5, 3),
    (6, 4),
    (7, 6), (7, 3);
