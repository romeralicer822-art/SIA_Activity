# My system: IkliLumina

**Developer:** Romer Alicer (BSIT 2A)

### The problem in my own words

IkliLumina is the system assigned to me for our software development project. It aims to provide a digital solution to the problem identified in the project requirements. The system will help its intended users perform their tasks more easily, organize information, and manage records efficiently.

### Roles

| Role | What they can do |
|---|---|
| Administrator | Manages the system, users, and records. |
| User | Uses the system's available features and manages permitted information. |

### Resources (my database tables)

| Resource | Fields |
|---|---|
| Users | id, name, email, password, role |
| Records | id, name, description, created_at |
| Activity Logs | id, user_id, action, created_at |

### Key feature

The system will validate information before saving or updating records. These important checks must also be performed in PHP because users can bypass React and send requests directly to the API. PHP ensures that the rules are followed and unauthorized actions are blocked.

### Rules (who can do what)

- Only the administrator can manage user accounts and system settings.
- Users can only access features allowed for their assigned roles.
- Users must provide valid information before submitting records.
- The PHP API must check permissions before allowing changes to database records.
