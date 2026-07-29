import { useState } from 'react';
import UserManagement from '../components/Admin/UserManagement';
import ConfigPanel from '../components/Admin/ConfigPanel';
import BackupPanel from '../components/Admin/BackupPanel';
import WebhookConfig from '../components/Admin/WebhookConfig';
import ProtectedRoute from '../components/common/ProtectedRoute';
import './AdminPage.css';

const AdminPage = () => {
  const [activeTab, setActiveTab] = useState('users');

  const tabs = [
    { id: 'users', label: 'User Management' },
    { id: 'config', label: 'Configuration' },
    { id: 'backup', label: 'Backup & Restore' },
    { id: 'webhooks', label: 'Webhooks' },
  ];

  const renderContent = () => {
    switch (activeTab) {
      case 'users':
        return <UserManagement />;
      case 'config':
        return <ConfigPanel />;
      case 'backup':
        return <BackupPanel />;
      case 'webhooks':
        return <WebhookConfig />;
      default:
        return <UserManagement />;
    }
  };

  return (
    <ProtectedRoute requiredRoles={['admin']}>
      <div className="admin-page">
        <div className="page-header">
          <h1>Administration</h1>
        </div>

        <div className="admin-tabs">
          {tabs.map((tab) => (
            <button
              key={tab.id}
              className={`tab-btn ${activeTab === tab.id ? 'active' : ''}`}
              onClick={() => setActiveTab(tab.id)}
            >
              {tab.label}
            </button>
          ))}
        </div>

        <div className="admin-content">
          {renderContent()}
        </div>
      </div>
    </ProtectedRoute>
  );
};

export default AdminPage;