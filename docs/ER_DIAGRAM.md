# Database Entity-Relationship Diagram (ER Diagram)

## Entity-Relationship Diagram (ERDPlus Style)

![Entity-Relationship Diagram (ERDPlus style)](er_diagram.png)

## Relational Database Schema

![Relational Schema](relational_schema.png)

## Mermaid Diagram

```mermaid
erDiagram
    CATEGORIES ||--o{ TASKS : "classifies (1:N)"
    PRIORITIES ||--o{ TASKS : "ranks (1:N)"
    STATUSES   ||--o{ TASKS : "tracks (1:N)"
    TASKS      ||--o{ TASK_TAGS : "has"
    TAGS       ||--o{ TASK_TAGS : "applied to"

    CATEGORIES {
        int id PK
        varchar name UK
        varchar color
    }

    PRIORITIES {
        int id PK
        varchar name UK
        tinyint level UK
        varchar color
    }

    STATUSES {
        int id PK
        varchar name UK
        varchar color
    }

    TASKS {
        int id PK
        varchar title
        text description
        int category_id FK
        int priority_id FK
        int status_id FK
        date due_date
        tinyint is_archived
        datetime created_at
        datetime updated_at
    }

    TAGS {
        int id PK
        varchar name UK
        varchar color
    }

    TASK_TAGS {
        int task_id PK, FK
        int tag_id PK, FK
    }
```

## Justification of Table Structures and Relationships

1. **`categories` → `tasks` (One-to-Many, `1:N`)**
   - Each task belongs to exactly one category (`Studies`, `Work`, `Shopping`, `Home`, `Personal`).
   - Using a separate table avoids repeating category names and colors in every task row and prevents typos.
   - `ON DELETE RESTRICT` prevents accidentally deleting a category that still has tasks assigned.

2. **`priorities` → `tasks` (One-to-Many, `1:N`)**
   - Each task has one priority (`Low`, `Medium`, `High`).
   - The `level` column (`1`, `2`, `3`) allows accurate SQL sorting from Low to High or High to Low instead of alphabetical sorting.

3. **`statuses` → `tasks` (One-to-Many, `1:N`)**
   - Each task has one current workflow status (`Pending`, `In Progress`, `Completed`, `Cancelled`).
   - Separating statuses makes `GROUP BY` status counts and quick status updates clean and consistent.

4. **`tasks` ↔ `tags` via `task_tags` (Many-to-Many, `M:N`)**
   - A single task can carry several tags (for example, *Algorithms midterm* has `#Exam`, `#Reading`, and `#Urgent`).
   - A single tag (for example, `#Urgent`) can be linked to many different tasks.
   - The junction table `task_tags` uses a composite primary key `(task_id, tag_id)` to prevent duplicate links.
   - `ON DELETE CASCADE` automatically cleans up link rows when a task or a tag is deleted.

5. **Audit & Management Columns in `tasks`**
   - `due_date`: optional deadline used to calculate overdue and upcoming (7-day) notifications.
   - `is_archived`: soft archive flag (`0` = active, `1` = archived) so finished tasks can be hidden without deleting them.
   - `created_at` / `updated_at`: automatic timestamps used for sorting and monthly productivity statistics.
