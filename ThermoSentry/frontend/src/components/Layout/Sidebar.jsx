import { useState } from 'react';
import { NavLink, useLocation } from 'react-router-dom';
import './Sidebar.css';

const MENU_CONFIG = {
  operator: [
    { section: 'Monitoring', items: [
      { path: '/dashboard', label: 'Dashboard', icon: '📊' },
      { path: '/sensors', label: 'Sensors', icon: '📡' },
      { path: '/alerts', label: 'Alerts', icon: '🔔' },
    ]},
    { section: 'Equipment', items: [
      { path: '/equipment', label: 'Equipment List', icon: '🏭' },
      { path: '/maintenance', label: 'Maintenance', icon: '🔧' },
    ]},
  ],
  supervisor: [
    { section: 'Monitoring', items: [
      { path: '/dashboard', label: 'Dashboard', icon: '📊' },
      { path: '/sensors', label: 'Sensors', icon: '📡' },
      { path: '/alerts', label: 'Alerts', icon: '🔔' },
    ]},
    { section: 'Equipment', items: [
      { path: '/equipment', label: 'Equipment List', icon: '🏭' },
      { path: '/maintenance', label: 'Maintenance', icon: '🔧' },
    ]},
    { section: 'Management', items: [
      { path: '/reports', label: 'Reports', icon: '📈' },
      { path: '/team', label: 'Team', icon: '👥' },
    ]},
  ],
  admin: [
    { section: 'Monitoring', items: [
      { path: '/dashboard', label: 'Dashboard', icon: '📊' },
      { path: '/sensors', label: 'Sensors', icon: '📡' },
      { path: '/alerts', label: 'Alerts', icon: '🔔' },
    ]},
    { section: 'Equipment', items: [
      { path: '/equipment', label: 'Equipment List', icon: '🏭' },
      { path: '/maintenance', label: 'Maintenance', icon: '🔧' },
    ]},
    { section: 'Management', items: [
      { path: '/reports', label: 'Reports', icon: '📈' },
      { path: '/team', label: 'Team', icon: '👥' },
      { path: '/audit-log', label: 'Audit Log', icon: '📋' },
    ]},
    { section: 'System', items: [
      { path: '/settings', label: 'Settings', icon: '⚙️' },
      { path: '/users', label: 'User Management', icon: '🔐' },
    ]},
  ],
};

const Sidebar = ({ role = 'operator', isCollapsed = false, onToggle }) => {
  const [collapsedSections, setCollapsedSections] = useState({});
  const location = useLocation();

  const menuSections = MENU_CONFIG[role] || MENU_CONFIG.operator;

  const toggleSection = (section) => {
    setCollapsedSections((prev) => ({
      ...prev,
      [section]: !prev[section],
    }));
  };

  const isActive = (path) => location.pathname === path;

  return (
    <aside className={`sidebar ${isCollapsed ? 'collapsed' : ''}`}>
      <div className="sidebar-header">
        {!isCollapsed && <span className="sidebar-role-label">{role}</span>}
        <button className="sidebar-toggle" onClick={onToggle} aria-label="Toggle sidebar">
          {isCollapsed ? '▶' : '◀'}
        </button>
      </div>

      <nav className="sidebar-nav">
        {menuSections.map((section) => (
          <div key={section.section} className="sidebar-section">
            {!isCollapsed && (
              <button
                className="sidebar-section-header"
                onClick={() => toggleSection(section.section)}
              >
                <span>{section.section}</span>
                <span className={`section-chevron ${collapsedSections[section.section] ? 'collapsed' : ''}`}>
                  ▾
                </span>
              </button>
            )}

            {(!collapsedSections[section.section] || isCollapsed) && (
              <ul className="sidebar-menu">
                {section.items.map((item) => (
                  <li key={item.path}>
                    <NavLink
                      to={item.path}
                      className={`sidebar-link ${isActive(item.path) ? 'active' : ''}`}
                      title={isCollapsed ? item.label : undefined}
                    >
                      <span className="sidebar-icon">{item.icon}</span>
                      {!isCollapsed && <span className="sidebar-label">{item.label}</span>}
                    </NavLink>
                  </li>
                ))}
              </ul>
            )}
          </div>
        ))}
      </nav>
    </aside>
  );
};

export default Sidebar;
