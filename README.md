# My system: HatianLumina ΓÇô Shared Expense Splitter

**Developer:** Romer Alicer (BSIT-3A)

### The problem in my own words

Students who share boarding houses or travel together often have difficulty tracking their shared expenses. Sometimes, they forget who paid for groceries, rent, transportation, and other expenses. This can cause confusion and arguments when it is time to pay. My system will help users record expenses, calculate each member's balance, and identify who needs to pay whom.

### Roles

| Role | What they can do |
|---|---|
| Group Owner | Create and manage groups, invite members, remove members, view group expenses, and monitor balances. |
| Member | View groups they belong to, add expenses, edit their own expenses, and record settlements. |

### Resources (my database tables)

| Resource | Fields |
|---|---|
| Users | id, full_name, email, password, role, created_at |
| Groups | id, group_name, description, owner_id, created_at |
| Group_Members | id, group_id, user_id, joined_at |
| Expenses | id, group_id, payer_id, description, amount, expense_date, created_by |
| Expense_Shares | id, expense_id, user_id, share_amount |
| Settlements | id, group_id, from_user_id, to_user_id, amount, settlement_date, created_by |

### Key feature

The system calculates how much each member has paid and how much they owe based on shared expenses. It also creates a simplified payment list showing who should pay whom using fewer transactions. This calculation must be checked in PHP because users should not be able to change their balances or payment information by modifying the React frontend.

### Rules (who can do what)

- Only the Group Owner can create groups, invite members, and remove members from their groups.
- Members can only access groups where they are registered members.
- Members can only add expenses to groups they belong to.
- Members can only edit or delete expenses that they personally added.
- Only authorized group members can record settlements.
- Users can only view expenses, balances, and settlements belonging to their groups.
- PHP must verify user roles, group membership, and expense ownership before allowing any changes.
