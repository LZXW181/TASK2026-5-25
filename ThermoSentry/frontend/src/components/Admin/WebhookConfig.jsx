import { useState, useEffect } from 'react';
import { getWebhooks, createWebhook, updateWebhook, deleteWebhook, testWebhook } from '../../api/admin';

const WebhookConfig = () => {
  const [webhooks, setWebhooks] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editingWebhook, setEditingWebhook] = useState(null);
  const [testing, setTesting] = useState(null);
  const [error, setError] = useState(null);
  const [success, setSuccess] = useState(null);
  const [formData, setFormData] = useState({
    url: '',
    events: [],
    active: true,
  });

  const eventTypes = [
    { value: 'alert.created', label: 'Alert Created' },
    { value: 'alert.acknowledged', label: 'Alert Acknowledged' },
    { value: 'alert.resolved', label: 'Alert Resolved' },
    { value: 'sensor.offline', label: 'Sensor Offline' },
    { value: 'backup.completed', label: 'Backup Completed' },
    { value: 'backup.failed', label: 'Backup Failed' },
  ];

  useEffect(() => {
    loadWebhooks();
  }, []);

  const loadWebhooks = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await getWebhooks();
      setWebhooks(data);
    } catch (err) {
      console.error('Failed to load webhooks:', err);
      setError('Failed to load webhooks');
    } finally {
      setLoading(false);
    }
  };

  const handleChange = (e) => {
    const { name, value } = e.target;
    setFormData((prev) => ({ ...prev, [name]: value }));
  };

  const handleEventToggle = (eventValue) => {
    setFormData((prev) => ({
      ...prev,
      events: prev.events.includes(eventValue)
        ? prev.events.filter((e) => e !== eventValue)
        : [...prev.events, eventValue],
    }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      setError(null);
      setSuccess(null);
      if (editingWebhook) {
        await updateWebhook(editingWebhook.id, formData);
        setSuccess('Webhook updated successfully');
      } else {
        await createWebhook(formData);
        setSuccess('Webhook created successfully');
      }
      setShowForm(false);
      setEditingWebhook(null);
      resetForm();
      await loadWebhooks();
    } catch (err) {
      console.error('Failed to save webhook:', err);
      setError(err.response?.data?.message || 'Failed to save webhook');
    }
  };

  const handleEdit = (webhook) => {
    setEditingWebhook(webhook);
    setFormData({
      url: webhook.url,
      events: webhook.events || [],
      active: webhook.active,
    });
    setShowForm(true);
  };

  const handleDelete = async (webhookId) => {
    if (!window.confirm('Are you sure you want to delete this webhook?')) return;
    try {
      setError(null);
      setSuccess(null);
      await deleteWebhook(webhookId);
      setSuccess('Webhook deleted successfully');
      await loadWebhooks();
    } catch (err) {
      console.error('Failed to delete webhook:', err);
      setError('Failed to delete webhook');
    }
  };

  const handleTest = async (webhook) => {
    try {
      setTesting(webhook.id);
      setError(null);
      setSuccess(null);
      await testWebhook(webhook.id);
      setSuccess('Test webhook sent successfully');
    } catch (err) {
      console.error('Failed to test webhook:', err);
      setError('Failed to send test webhook');
    } finally {
      setTesting(null);
    }
  };

  const resetForm = () => {
    setFormData({
      url: '',
      events: [],
      active: true,
    });
  };

  if (loading) {
    return (
      <div className="webhook-config-loading">
        <div className="loading-spinner" />
        <p>Loading webhooks...</p>
      </div>
    );
  }

  return (
    <div className="webhook-config-container">
      <div className="webhook-config-header">
        <h1>Webhook Configuration</h1>
        <button
          className="add-webhook-btn"
          onClick={() => {
            resetForm();
            setEditingWebhook(null);
            setShowForm(true);
          }}
        >
          Add Webhook
        </button>
      </div>

      {error && <div className="webhook-error-banner">{error}</div>}
      {success && <div className="webhook-success-banner">{success}</div>}

      {showForm && (
        <div className="webhook-form-overlay">
          <div className="webhook-form">
            <h3>{editingWebhook ? 'Edit Webhook' : 'Add Webhook'}</h3>
            <form onSubmit={handleSubmit}>
              <div className="form-group">
                <label htmlFor="url">Webhook URL</label>
                <input
                  type="url"
                  id="url"
                  name="url"
                  value={formData.url}
                  onChange={handleChange}
                  placeholder="https://example.com/webhook"
                  required
                />
              </div>

              <div className="form-group">
                <label>Event Types</label>
                <div className="event-types-grid">
                  {eventTypes.map((event) => (
                    <label key={event.value} className="event-checkbox">
                      <input
                        type="checkbox"
                        checked={formData.events.includes(event.value)}
                        onChange={() => handleEventToggle(event.value)}
                      />
                      <span>{event.label}</span>
                    </label>
                  ))}
                </div>
              </div>

              <div className="form-group">
                <label className="checkbox-label">
                  <input
                    type="checkbox"
                    checked={formData.active}
                    onChange={(e) => setFormData((prev) => ({ ...prev, active: e.target.checked }))}
                  />
                  <span>Active</span>
                </label>
              </div>

              <div className="form-actions">
                <button
                  type="button"
                  className="cancel-btn"
                  onClick={() => {
                    setShowForm(false);
                    setEditingWebhook(null);
                  }}
                >
                  Cancel
                </button>
                <button type="submit" className="save-btn">
                  {editingWebhook ? 'Update' : 'Create'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <div className="webhook-list">
        {webhooks.length === 0 ? (
          <div className="empty-state">No webhooks configured</div>
        ) : (
          <table className="webhook-table">
            <thead>
              <tr>
                <th>URL</th>
                <th>Events</th>
                <th>Status</th>
                <th>Last Triggered</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {webhooks.map((webhook) => (
                <tr key={webhook.id}>
                  <td className="webhook-url">{webhook.url}</td>
                  <td>
                    <div className="event-tags">
                      {(webhook.events || []).map((event) => (
                        <span key={event} className="event-tag">
                          {event}
                        </span>
                      ))}
                    </div>
                  </td>
                  <td>
                    <span
                      className={`status-badge ${webhook.active ? 'active' : 'inactive'}`}
                    >
                      {webhook.active ? 'Active' : 'Inactive'}
                    </span>
                  </td>
                  <td>
                    {webhook.last_triggered
                      ? new Date(webhook.last_triggered).toLocaleString()
                      : 'Never'}
                  </td>
                  <td className="actions-cell">
                    <button
                      className="test-btn"
                      onClick={() => handleTest(webhook)}
                      disabled={testing === webhook.id}
                    >
                      {testing === webhook.id ? 'Testing...' : 'Test'}
                    </button>
                    <button
                      className="edit-btn"
                      onClick={() => handleEdit(webhook)}
                    >
                      Edit
                    </button>
                    <button
                      className="delete-btn"
                      onClick={() => handleDelete(webhook.id)}
                    >
                      Delete
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
};

export default WebhookConfig;
