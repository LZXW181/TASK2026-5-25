import { useState } from 'react';
import Header from './Header';
import Sidebar from './Sidebar';
import AlertTicker from './AlertTicker';
import './AppLayout.css';

const AppLayout = ({ children, user, notifications, onLogout }) => {
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);

  return (
    <div className="app-layout">
      <AlertTicker wsUrl="ws://localhost:8000/ws/alerts" />
      <Header user={user} notifications={notifications} onLogout={onLogout} />
      <div className="app-body">
        <Sidebar
          role={user?.role || 'operator'}
          isCollapsed={sidebarCollapsed}
          onToggle={() => setSidebarCollapsed((prev) => !prev)}
        />
        <main className="app-main">
          {children}
        </main>
      </div>
    </div>
  );
};

export default AppLayout;
