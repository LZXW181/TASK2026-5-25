import { useState, useEffect } from 'react';
import AlertList from '../components/Alerts/AlertList';
import AlertFilters from '../components/Alerts/AlertFilters';
import LoadingSpinner from '../components/common/LoadingSpinner';
import { getAlerts } from '../api/alerts';
import './AlertsPage.css';

const AlertsPage = () => {
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);
  const [filters, setFilters] = useState({
    status: '',
    severity: '',
    startDate: '',
    endDate: '',
  });

  useEffect(() => {
    loadStats();
  }, []);

  const loadStats = async () => {
    try {
      setLoading(true);
      const [activeAlerts, criticalAlerts, warningAlerts] = await Promise.all([
        getAlerts({ status: 'active' }),
        getAlerts({ status: 'active', severity: 'critical' }),
        getAlerts({ status: 'active', severity: 'warning' }),
      ]);

      setStats({
        totalActive: activeAlerts?.length || 0,
        critical: criticalAlerts?.length || 0,
        warning: warningAlerts?.length || 0,
      });
    } catch (error) {
      console.error('Failed to load alert stats:', error);
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="alerts-page">
      <div className="page-header">
        <h1>Alerts</h1>
      </div>

      <div className="alerts-stats">
        {loading ? (
          <LoadingSpinner size="small" />
        ) : stats ? (
          <>
            <div className="stat-card total">
              <span className="stat-value">{stats.totalActive}</span>
              <span className="stat-label">Total Active</span>
            </div>
            <div className="stat-card critical">
              <span className="stat-value">{stats.critical}</span>
              <span className="stat-label">Critical</span>
            </div>
            <div className="stat-card warning">
              <span className="stat-value">{stats.warning}</span>
              <span className="stat-label">Warning</span>
            </div>
          </>
        ) : null}
      </div>

      <AlertFilters filters={filters} onFilterChange={setFilters} />

      <AlertList filters={filters} />
    </div>
  );
};

export default AlertsPage;