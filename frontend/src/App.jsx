import { useEffect, useState } from 'react'
import { api } from './api.js'

const today = () => new Date().toISOString().slice(0, 10)

const money = (value) =>
  '₱' + Number(value || 0).toLocaleString('en-PH', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })

export default function App() {
  const [user, setUser] = useState(null)
  const [page, setPage] = useState('dashboard')
  const [groups, setGroups] = useState([])
  const [group, setGroup] = useState(null)
  const [balances, setBalances] = useState([])
  const [payments, setPayments] = useState([])
  const [expenses, setExpenses] = useState([])
  const [settlements, setSettlements] = useState([])
  const [error, setError] = useState('')
  const [message, setMessage] = useState('')
  const [loading, setLoading] = useState(false)

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')

  const [groupName, setGroupName] = useState('')
  const [groupDescription, setGroupDescription] = useState('')
  const [editingGroup, setEditingGroup] = useState(null)

  const [memberEmail, setMemberEmail] = useState('')

  const [expenseDescription, setExpenseDescription] = useState('')
  const [expenseAmount, setExpenseAmount] = useState('')
  const [payerId, setPayerId] = useState('')
  const [expenseDate, setExpenseDate] = useState(today())

  const [fromUserId, setFromUserId] = useState('')
  const [toUserId, setToUserId] = useState('')
  const [settlementAmount, setSettlementAmount] = useState('')
  const [settlementDate, setSettlementDate] = useState(today())

  async function checkSession() {
    try {
      const data = await api.get('me.php')

      if (data.user) {
        setUser(data.user)
        setPage('dashboard')
        await loadGroups()
      }
    } catch (error) {
      setUser(null)
    }
  }

  async function login(e) {
    e.preventDefault()
    setError('')
    setLoading(true)

    try {
      const data = await api.post('login.php', {
        email,
        password,
      })

      setUser(data.user)
      setPage('dashboard')
      await loadGroups()
      setPassword('')
    } catch (e) {
      setError(e.message)
    } finally {
      setLoading(false)
    }
  }

  async function logout() {
    setError('')
    setMessage('')

    try {
      await api.post('logout.php', {})
      setMessage()
    } catch (e) {
      setError('Logout request failed: ' + e.message)
    } finally {
      setUser(null)
      setGroup(null)
      setGroups([])
      setBalances([])
      setPayments([])
      setExpenses([])
      setSettlements([])
      setPage('dashboard')
    }
  }

  async function loadGroups() {
    try {
      const data = await api.get('groups.php')
      setGroups(data)
    } catch (e) {
      setError(e.message)
    }
  }

  async function loadGroupData(selectedGroup) {
    if (!selectedGroup) return

    setGroup(selectedGroup)
    setError('')
    setLoading(true)

    try {
      const [balanceData, expenseData, settlementData] =
        await Promise.all([
          api.get(`balances.php?group_id=${selectedGroup.id}`),
          api.get(`expenses.php?group_id=${selectedGroup.id}`),
          api.get(`settlements.php?group_id=${selectedGroup.id}`),
        ])

      setBalances(balanceData.balances || [])
      setPayments(balanceData.who_pays_whom || [])
      setExpenses(expenseData.expenses || [])
      setSettlements(settlementData || [])
    } catch (e) {
      setError(e.message)
    } finally {
      setLoading(false)
    }
  }

  async function createGroup(e) {
    e.preventDefault()
    setError('')

    try {
      await api.post('groups.php', {
        group_name: groupName,
        description: groupDescription,
      })

      setGroupName('')
      setGroupDescription('')
      setMessage('Group created successfully')
      await loadGroups()
    } catch (e) {
      setError(e.message)
    }
  }

  async function saveGroup(e) {
    e.preventDefault()

    try {
      await api.put('groups.php', {
        id: editingGroup.id,
        group_name: editingGroup.group_name,
        description: editingGroup.description || '',
      })

      setEditingGroup(null)
      await loadGroups()
      setMessage('Group updated successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function deleteGroup(id) {
    if (!window.confirm('Delete this group and all its expenses?')) return

    try {
      await api.del(`groups.php?id=${id}`)
      if (group?.id === id) setGroup(null)
      await loadGroups()
      setMessage('Group deleted successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function addMember(e) {
    e.preventDefault()
    if (!group) return

    try {
      await api.post('group_members.php', {
        group_id: group.id,
        email: memberEmail,
      })

      setMemberEmail('')
      await loadGroupData(group)
      setMessage('Member added successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function removeMember(memberId) {
    if (!group) return
    if (!window.confirm('Remove this member from the group?')) return

    try {
      await api.del(
        `group_members.php?group_id=${group.id}&user_id=${memberId}`
      )
      await loadGroupData(group)
      setMessage('Member removed successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function addExpense(e) {
    e.preventDefault()
    if (!group || balances.length === 0) return

    const amount = Number(expenseAmount)

    if (!Number.isFinite(amount) || amount <= 0) {
      setError('Enter a valid expense amount')
      return
    }

    const cents = Math.round(amount * 100)
    const baseShare = Math.floor(cents / balances.length)
    const remainder = cents - baseShare * balances.length

    const shares = balances.map((member, index) => ({
      user_id: member.user_id,      share_amount: (
        (baseShare + (index === 0 ? remainder : 0)) / 100
      ).toFixed(2),
    }))

    try {
      await api.post('expenses.php', {
        group_id: group.id,
        payer_id: Number(payerId),
        description: expenseDescription,
        amount: amount.toFixed(2),
        expense_date: expenseDate,
        shares,
      })

      setExpenseDescription('')
      setExpenseAmount('')
      await loadGroupData(group)
      setMessage('Expense added successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function deleteExpense(id) {
    if (!window.confirm('Delete this expense?')) return

    try {
      await api.del(`expenses.php?id=${id}`)
      await loadGroupData(group)
      setMessage('Expense deleted successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function addSettlement(e) {
    e.preventDefault()
    if (!group) return

    try {
      await api.post('settlements.php', {
        group_id: group.id,
        from_user_id: Number(fromUserId),
        to_user_id: Number(toUserId),
        amount: Number(settlementAmount).toFixed(2),
        settlement_date: settlementDate,
      })

      setSettlementAmount('')
      await loadGroupData(group)
      setMessage('Payment recorded successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  async function deleteSettlement(id) {
    if (!window.confirm('Delete this payment record?')) return

    try {
      await api.del(`settlements.php?id=${id}`)
      await loadGroupData(group)
      setMessage('Payment deleted successfully')
    } catch (e) {
      setError(e.message)
    }
  }

  function navigate(destination) {
    setPage(destination)
    setError('')
    setMessage('')
  }

  if (!user) {
    return (
      <div className="login-screen">
        <form className="login-card" onSubmit={login}>
          <div className="brand-icon">H</div>
          <h1>HatianLumina</h1>
          <p className="subtitle">Shared Expense Splitter</p>

          {error && <div className="alert error">{error}</div>}

          <label>Email address</label>
          <input
            type="email"
            value={email}
            onChange={e => setEmail(e.target.value)}
            placeholder="Enter your email"
            required
          />

          <label>Password</label>
          <input
            type="password"
            value={password}
            onChange={e => setPassword(e.target.value)}
            placeholder="Enter your password"
            required
          />

          <button className="primary full" disabled={loading}>
            {loading ? 'Signing in...' : 'Sign in'}
          </button>

          <div className="login-note">
            <p><strong>Sample Accounts for Testing</strong></p>
            <p>Password for all accounts: <strong>password</strong></p>

            <div style={{
              display: 'flex',
              flexDirection: 'column',
              gap: '8px',
              marginTop: '12px'
            }}>
              {[
                { name: 'Romer Alicer (Owner)', email: 'romer@example.com' },
                { name: 'Juan Dela Cruz (Member)', email: 'juan@example.com' },
                { name: 'Maria Santos (Member)', email: 'maria@example.com' },
              ].map(account => (
                <button
                  key={account.email}
                  type="button"
                  onClick={() => {
                    setEmail(account.email)
                    setPassword('password')
                  }}
                  style={{
                    padding: '10px',
                    border: '1px solid #dce3ec',
                    borderRadius: '8px',
                    background: '#f5f9ff',
                    cursor: 'pointer',
                    textAlign: 'left'
                  }}
                >
                  {account.name} — {account.email}
                </button>
              ))}
            </div>
          </div>
        </form>
      </div>
    )
  }

  const totalExpenses = expenses.reduce(
    (sum, item) => sum + Number(item.amount), 0
  )

  const myBalance = balances.find(
    member => Number(member.user_id) === Number(user.id)
  )

  return (
    <div className="app-layout">
      <aside className="sidebar">
        <div className="sidebar-brand">
          <div className="brand-icon small">H</div>
          <div>
            <strong>HatianLumina</strong>
            <small>Shared Expense Splitter</small>
          </div>
        </div>

        <div className="menu-label">MENU</div>

        {[
          ['dashboard', '▦', 'Dashboard'],
          ['groups', '◫', 'My Groups'],
          ['expenses', '↗', 'Expenses'],
          ['balances', '₱', 'Balances'],
          ['settlements', '⇄', 'Settlements'],
        ].map(([key, icon, label]) => (
          <button
            key={key}
            className={`nav-button ${page === key ? 'active' : ''}`}
            onClick={() => navigate(key)}
          >
            <span>{icon}</span>{label}
          </button>
        ))}

        <div className="sidebar-bottom">
          <div className="user-info">
            <div className="avatar">
              {(user.full_name || 'U').charAt(0).toUpperCase()}
            </div>
            <div>
              <strong>{user.full_name}</strong>
              <small>{user.role}</small>
            </div>
          </div>

          <button
            className="logout-button"
            type="button"
            onClick={logout}
          >
            <span aria-hidden="true">↪</span>
            Log out
          </button>
        </div>
      </aside>

      <main className="main-content">
        <header className="topbar">
          <div>
            <h2>
              {page === 'dashboard' ? 'Dashboard' :
               page === 'groups' ? 'My Groups' :
               page === 'expenses' ? 'Expenses' :
               page === 'balances' ? 'Balances' : 'Settlements'}
            </h2>
            <p>Manage and track your shared expenses.</p>
          </div>

          <div className="topbar-user">
            <span>Welcome, {user.full_name}</span>
            <div className="avatar">
              {user.full_name.charAt(0)}
            </div>
          </div>
        </header>

        <section className="content-area">
          {error && (
            <div className="alert error">
              {error}
              <button onClick={() => setError('')}>×</button>
            </div>
          )}

          {message && (
            <div className="alert success">
              {message}
              <button onClick={() => setMessage('')}>×</button>
            </div>
          )}          {loading && <p className="muted">Loading data...</p>}

          {page === 'dashboard' && (
            <>
              <div className="welcome-banner">
                <div>
                  <h1>Welcome to HatianLumina!</h1>
                  <p>Keep your group expenses organized and balanced.</p>
                </div>
                <span className="banner-symbol">₱</span>
              </div>

              <div className="stats-grid">
                <div className="stat-card">
                  <span>Total Groups</span>
                  <strong>{groups.length}</strong>
                  <small>Your shared expense groups</small>
                </div>
                <div className="stat-card">
                  <span>Total Expenses</span>
                  <strong>{money(totalExpenses)}</strong>
                  <small>Selected group expenses</small>
                </div>
                <div className="stat-card">
                  <span>Group Members</span>
                  <strong>{balances.length}</strong>
                  <small>Selected group members</small>
                </div>
              </div>

              <div className="panel">
                <div className="panel-heading">
                  <div>
                    <h3>Your Groups</h3>
                    <p>Select a group to see its expenses and balances.</p>
                  </div>
                  <button className="primary" onClick={() => navigate('groups')}>
                    Manage Groups
                  </button>
                </div>

                <div className="group-grid">
                  {groups.map(item => (
                    <div className="group-card" key={item.id}>
                      <div className="group-symbol">⌂</div>
                      <h3>{item.group_name}</h3>
                      <p>{item.description || 'No description'}</p>
                      <button
                        className="secondary full"
                        onClick={() => {
                          loadGroupData(item)
                          navigate('expenses')
                        }}
                      >
                        Open Group
                      </button>
                    </div>
                  ))}
                  {groups.length === 0 && (
                    <p className="muted">No groups yet. Create your first group.</p>
                  )}
                </div>
              </div>
            </>
          )}

          {page === 'groups' && (
            <>
              <div className="panel">
                <h3>Create a New Group</h3>
                <form className="form-grid" onSubmit={createGroup}>
                  <div>
                    <label>Group name</label>
                    <input
                      value={groupName}
                      onChange={e => setGroupName(e.target.value)}
                      placeholder="Example: Boarding House"
                      required
                    />
                  </div>
                  <div>
                    <label>Description</label>
                    <input
                      value={groupDescription}
                      onChange={e => setGroupDescription(e.target.value)}
                      placeholder="Optional description"
                    />
                  </div>
                  <button className="primary">Create Group</button>
                </form>
                {user.role !== 'owner' && (
                  <p className="muted">
                    Only owner accounts can create groups.
                  </p>
                )}
              </div>

              <div className="panel">
                <h3>All Groups</h3>
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr><th>Group</th><th>Description</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                      {groups.map(item => (
                        <tr key={item.id}>
                          <td><strong>{item.group_name}</strong></td>
                          <td>{item.description || '—'}</td>
                          <td className="table-actions">
                            <button className="secondary" onClick={() => {
                              setGroup(item)
                              loadGroupData(item)
                            }}>Open</button>
                            {Number(item.owner_id) === Number(user.id) && <>
                              <button className="secondary" onClick={() =>
                                setEditingGroup(item)
                              }>Edit</button>
                              <button className="danger-button" onClick={() =>
                                deleteGroup(item.id)
                              }>Delete</button>
                            </>}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>

              {editingGroup && (
                <div className="panel">
                  <h3>Edit Group</h3>
                  <form className="form-grid" onSubmit={saveGroup}>
                    <input
                      value={editingGroup.group_name}
                      onChange={e => setEditingGroup({
                        ...editingGroup, group_name: e.target.value
                      })}
                      required
                    />
                    <input
                      value={editingGroup.description || ''}
                      onChange={e => setEditingGroup({
                        ...editingGroup, description: e.target.value
                      })}
                      placeholder="Description"
                    />
                    <button className="primary">Save Changes</button>
                    <button type="button" className="secondary"
                      onClick={() => setEditingGroup(null)}>Cancel</button>
                  </form>
                </div>
              )}
            </>
          )}

          {page === 'expenses' && (
            <>
              <div className="panel">
                <div className="panel-heading">
                  <div>
                    <h3>Group Expenses</h3>
                    <p>{group?.group_name || 'Select a group below'}</p>
                  </div>
                  <select value={group?.id || ''} onChange={e => {
                    const selected = groups.find(g =>
                      Number(g.id) === Number(e.target.value)
                    )
                    if (selected) loadGroupData(selected)
                  }}>
                    <option value="">Select group</option>
                    {groups.map(g => (
                      <option key={g.id} value={g.id}>{g.group_name}</option>
                    ))}
                  </select>
                </div>

                {group && (
                  <form className="form-grid" onSubmit={addExpense}>
                    <div>
                      <label>Expense description</label>
                      <input value={expenseDescription}
                        onChange={e => setExpenseDescription(e.target.value)}
                        placeholder="Example: Monthly groceries" required />
                    </div>
                    <div>
                      <label>Amount (₱)</label>
                      <input type="number" min="0.01" step="0.01"
                        value={expenseAmount}
                        onChange={e => setExpenseAmount(e.target.value)}
                        placeholder="0.00" required />
                    </div>
                    <div>
                      <label>Paid by</label>
                      <select value={payerId}
                        onChange={e => setPayerId(e.target.value)} required>
                        <option value="">Select payer</option>
                        {balances.map(m => (
                          <option key={m.user_id} value={m.user_id}>
                            {m.full_name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label>Expense date</label>
                      <input type="date" value={expenseDate}
                        onChange={e => setExpenseDate(e.target.value)} required />
                    </div>
                    <p className="muted">
                      Expense amount will be divided equally among all group members.
                    </p>
                    <button className="primary">Add Expense</button>
                  </form>
                )}
              </div>

              <div className="panel">
                <h3>Expense History</h3>
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr><th>Description</th><th>Paid by</th><th>Date</th><th>Amount</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                      {expenses.map(item => (
                        <tr key={item.id}>
                          <td><strong>{item.description}</strong></td>
                          <td>{item.payer_name}</td>
                          <td>{item.expense_date}</td>
                          <td>{money(item.amount)}</td>
                          <td>
                            {Number(item.created_by) === Number(user.id) &&
                              <button className="danger-button"
                                onClick={() => deleteExpense(item.id)}>
                                Delete
                              </button>}                          </td>
                        </tr>
                      ))}
                      {expenses.length === 0 && (
                        <tr><td colSpan="5" className="empty">
                          No expenses found. Select a group.
                        </td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {page === 'balances' && (
            <>
              <div className="panel">
                <div className="panel-heading">
                  <div>
                    <h3>Member Balances</h3>
                    <p>{group?.group_name || 'Select a group to view balances'}</p>
                  </div>
                  <select value={group?.id || ''} onChange={e => {
                    const selected = groups.find(g =>
                      Number(g.id) === Number(e.target.value)
                    )
                    if (selected) loadGroupData(selected)
                  }}>
                    <option value="">Select group</option>
                    {groups.map(g => (
                      <option key={g.id} value={g.id}>{g.group_name}</option>
                    ))}
                  </select>
                </div>

                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr><th>Member</th><th>Paid</th><th>Share</th><th>Balance</th></tr>
                    </thead>
                    <tbody>
                      {balances.map(m => (
                        <tr key={m.user_id}>
                          <td><strong>{m.full_name}</strong></td>
                          <td>{money(m.paid)}</td>
                          <td>{money(m.share)}</td>
                          <td className={Number(m.balance) >= 0 ? 'positive' : 'negative'}>
                            {money(Math.abs(m.balance))}
                            {Number(m.balance) >= 0 ? ' to receive' : ' to pay'}
                          </td>
                        </tr>
                      ))}
                      {balances.length === 0 && (
                        <tr><td colSpan="4" className="empty">
                          Select a group to view member balances.
                        </td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>

              <div className="panel">
                <h3>Who Pays Whom?</h3>
                {payments.map((payment, index) => (
                  <div className="payment-row" key={index}>
                    <strong>{payment.from_user_name}</strong>
                    <span>pays</span>
                    <strong>{payment.to_user_name}</strong>
                    <b>{money(payment.amount)}</b>
                  </div>
                ))}
                {group && payments.length === 0 && (
                  <p className="muted">Everyone is settled up!</p>
                )}
              </div>
            </>
          )}

          {page === 'settlements' && (
            <>
              <div className="panel">
                <div className="panel-heading">
                  <div>
                    <h3>Record a Payment</h3>
                    <p>{group?.group_name || 'Select a group first'}</p>
                  </div>
                  <select value={group?.id || ''} onChange={e => {
                    const selected = groups.find(g =>
                      Number(g.id) === Number(e.target.value)
                    )
                    if (selected) loadGroupData(selected)
                  }}>
                    <option value="">Select group</option>
                    {groups.map(g => (
                      <option key={g.id} value={g.id}>{g.group_name}</option>
                    ))}
                  </select>
                </div>

                {group && (
                  <form className="form-grid" onSubmit={addSettlement}>
                    <div>
                      <label>From member</label>
                      <select value={fromUserId}
                        onChange={e => setFromUserId(e.target.value)} required>
                        <option value="">Who pays?</option>
                        {balances.map(m => (
                          <option key={m.user_id} value={m.user_id}>
                            {m.full_name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label>To member</label>
                      <select value={toUserId}
                        onChange={e => setToUserId(e.target.value)} required>
                        <option value="">Who receives?</option>
                        {balances.filter(m =>
                          Number(m.user_id) !== Number(fromUserId)
                        ).map(m => (
                          <option key={m.user_id} value={m.user_id}>
                            {m.full_name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label>Amount (₱)</label>
                      <input type="number" min="0.01" step="0.01"
                        value={settlementAmount}
                        onChange={e => setSettlementAmount(e.target.value)}
                        required />
                    </div>
                    <div>
                      <label>Payment date</label>
                      <input type="date" value={settlementDate}
                        onChange={e => setSettlementDate(e.target.value)}
                        required />
                    </div>
                    <button className="primary">Record Payment</button>
                  </form>
                )}
              </div>

              <div className="panel">
                <h3>Payment History</h3>
                <div className="table-wrap">
                  <table>
                    <thead>
                      <tr><th>From</th><th>To</th><th>Date</th><th>Amount</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                      {settlements.map(item => (
                        <tr key={item.id}>
                          <td>{item.from_user_name}</td>
                          <td>{item.to_user_name}</td>
                          <td>{item.settlement_date}</td>
                          <td>{money(item.amount)}</td>
                          <td>
                            {Number(item.created_by) === Number(user.id) &&
                              <button className="danger-button"
                                onClick={() => deleteSettlement(item.id)}>
                                Delete
                              </button>}
                          </td>
                        </tr>
                      ))}
                      {settlements.length === 0 && (
                        <tr><td colSpan="5" className="empty">
                          No payment records yet.
                        </td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </div>
            </>
          )}

          {page !== 'dashboard' && (
            <div className="panel">
              <h3>Group Members</h3>
              <p className="muted">
                {group?.group_name || 'Select a group to manage members.'}
              </p>

              {group && Number(group.owner_id) === Number(user.id) && (
                <form className="inline-form" onSubmit={addMember}>
                  <input type="email" placeholder="Member email address"
                    value={memberEmail}
                    onChange={e => setMemberEmail(e.target.value)} required />
                  <button className="primary">Add Member</button>
                </form>
              )}

              {balances.map(member => (
                <div className="member-row" key={member.user_id}>
                  <div className="avatar">{member.full_name.charAt(0)}</div>
                  <strong>{member.full_name}</strong>
                  {group &&
                    Number(group.owner_id) === Number(user.id) &&
                    Number(member.user_id) !== Number(user.id) && (
                      <button className="danger-button"
                        onClick={() => removeMember(member.user_id)}>
                        Remove
                      </button>
                    )}
                </div>
              ))}
            </div>
          )}
        </section>
      </main>
    </div>
  )
}
