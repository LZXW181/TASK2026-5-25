import { useState, useEffect } from 'react';
import { getConfig, updateConfig } from '../../api/admin';

const ConfigPanel = () => {
  const [config, setConfig] = useState(null);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState(null);
  const [success, setSuccess] = useState(null);

  useEffect(() => {
    loadConfig();
  }, []);

  const loadConfig = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await getConfig();
      setConfig(data);
    } catch (err) {
      console.error('Failed to load config:', err);
      setError('Failed to load configuration');
    } finally {
      setLoading(false);
    }
  };

  const handleChange = (key, value) => {
    setConfig((prev) => ({ ...prev, [key]: value }));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    try {
      setSaving(true);
      setError(null);
      setSuccess(null);
      await updateConfig(config);
      setSuccess('Configuration saved successfully');
    } catch (err) {
      console.error('Failed to save config:', err);
      setError('Failed to save configuration');
    } finally {
      setSaving(false);
    }
  };

  const configFields = [
    { key: 'backup_path', label: 'Backup Path', type: 'text', description: 'Directory path for storing backups' },
    { key: 'webhook_url', label: 'Webhook URL', type: 'url', description: 'Default webhook endpoint for notifications' },
    { key: 'alert_email', label: 'Alert Email', type: 'email', description: 'Email address for critical alerts' },
    { key: 'data_retention_days', label: 'Data Retention (days)', type: 'number', description: 'Number of days to retain sensor data' },
    { key: 'polling_interval', label: 'Polling Interval (seconds)', type: 'number', description: 'Sensor data polling frequency' },
    { key: 'max_alerts_per_hour', label: 'Max Alerts per Hour', type: 'number', description: 'Rate limit for alert notifications' },
    { key: 'enable_auto_backup', label: 'Enable Auto Backup', type: 'checkbox', description: 'Automatically backup data daily' },
    { key: 'enable_webhook_notifications', label: 'Enable Webhook Notifications', type: 'checkbox', description: 'Send notifications via webhook' },
  ];

  if (loading) {
    return (
      <div className="config-panel-loading">
        <div className="loading-spinner" />
        <p>Loading configuration...</p>
      </div>
    );
  }

  return (
    <div className="config-panel-container">
      <div className="config-panel-header">
        <h1>System Configuration</h1>
        <p className="config-subtitle">Configure system parameters and integrations</p>
      </div>

      {error && <div className="config-error-banner">{error}</div>}
      {success && <div className="config-success-banner">{success}</div>}

      <form onSubmit={handleSubmit} className="config-form">
        <div className="config-section">
          <h2>Storage & Backup</h2>
          <div className="config-fields">
            {configFields
              .filter((f) => ['backup_path', 'enable_auto_backup', 'data_retention_days'].includes(f.key))
              .map((field) => (
                <div key={field.key} className="config-field">
                  <label htmlFor={field.key}>{field.label}</label>
                  <p className="field-description">{field.description}</p>
                  {field.type === 'checkbox' ? (
                    <input
                      type="checkbox"
                      id={field.key}
                      checked={config[field.key] || false}
                      onChange={(e) => handleChange(field.key, e.target.checked)}
                    />
                  ) : (
                    <input
                      type={field.type}
                      id={field.key}
                      value={config[field.key] || ''}
                      onChange={(e) => handleChange(field.key, field.type === 'number' ? Number(e.target.value) : e.target.value)}
                    />
                  )}
                </div>
              ))}
          </div>
        </div>

        <div className="config-section">
          <h2>Notifications</h2>
          <div className="config-fields">
            {configFields
              .filter((f) => ['webhook_url', 'alert_email', 'enable_webhook_notifications', 'max_alerts_per_hour'].includes(f.key))
              .map((field) => (
                <div key={field.key} className="config-field">
                  <label htmlFor={field.key}>{field.label}</label>
                  <p className="field-description">{field.description}</p>
                  {field.type === 'checkbox' ? (
                    <input
                      type="checkbox"
                      id={field.key}
                      checked={config[field.key] || false}
                      onChange={(e) => handleChange(field.key, e.target.checked)}
                    />
                  ) : (
                    <input
                      type={field.type}
                      id={field.key}
                      value={config[field.key] || ''}
                      onChange={(e) => handleChange(field.key, field.type === 'number' ? Number(e.target.value) : e.target.value)}
                    />
                  )}
                </div>
              ))}
          </div>
        </div>

        <div className="config-section">
          <h2>Data Collection</h2>
          <div className="config-fields">
            {configFields
              .filter((f) => ['polling_interval'].includes(f.key))
              .map((field) => (
                <div key={field.key} className="config-field">
                  <label htmlFor={field.key}>{field.label}</label>
                  <p className="field-description">{field.description}</p>
                  <input
                    type={field.type}
                    id={field.key}
                    value={config[field.key] || ''}
                    onChange={(e) => handleChange(field.key, Number(e.target.value))}
                  />
                </div>
              ))}
          </div>
        </div>

        <div className="config-actions">
          <button
            type="button"
            className="reset-btn"
            onClick={loadConfig}
          >
            Reset
          </button>
          <button
            type="submit"
            className="save-btn"
            disabled={saving}
          >
            {saving ? 'Saving...' : 'Save Configuration'}
          </button>
        </div>
      </form>
    </div>
  );
};

export default ConfigPanel;
