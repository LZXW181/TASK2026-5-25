import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import FloorPlanGrid from '../components/FloorPlan/FloorPlanGrid';
import ThermalLegend from '../components/common/ThermalLegend';
import LoadingSpinner from '../components/common/LoadingSpinner';
import { getZones } from '../api/zones';
import './FloorPlanPage.css';

const FloorPlanPage = () => {
  const navigate = useNavigate();
  const [selectedZone, setSelectedZone] = useState(null);
  const [quickStats, setQuickStats] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadQuickStats();
  }, []);

  const loadQuickStats = async () => {
    try {
      setLoading(true);
      const zones = await getZones();
      const stats = calculateStats(zones);
      setQuickStats(stats);
    } catch (error) {
      console.error('Failed to load stats:', error);
    } finally {
      setLoading(false);
    }
  };

  const calculateStats = (zones) => {
    const totalRacks = zones.reduce((sum, z) => sum + (z.rack_count || 0), 0);
    const totalSensors = zones.reduce(
      (sum, z) => sum + (z.sensors?.length || 0),
      0
    );
    const activeAlerts = zones.reduce(
      (sum, z) => sum + (z.active_alerts || 0),
      0
    );

    return {
      totalZones: zones.length,
      totalRacks,
      totalSensors,
      activeAlerts,
    };
  };

  const handleZoneSelect = (zone) => {
    setSelectedZone(zone);
  };

  const handleRackSelect = (rack) => {
    navigate(`/racks/${rack.id}`);
  };

  return (
    <div className="floor-plan-page">
      <div className="page-header">
        <h1>Floor Plan</h1>
        <div className="header-actions">
          <ThermalLegend compact />
        </div>
      </div>

      <div className="floor-plan-content">
        <div className="main-content">
          <FloorPlanGrid
            onZoneSelect={handleZoneSelect}
            onRackSelect={handleRackSelect}
          />
        </div>

        <aside className="sidebar">
          <div className="sidebar-section">
            <h3>Quick Stats</h3>
            {loading ? (
              <LoadingSpinner size="small" />
            ) : quickStats ? (
              <div className="stats-list">
                <div className="stat-item">
                  <span className="stat-label">Zones</span>
                  <span className="stat-value">{quickStats.totalZones}</span>
                </div>
                <div className="stat-item">
                  <span className="stat-label">Racks</span>
                  <span className="stat-value">{quickStats.totalRacks}</span>
                </div>
                <div className="stat-item">
                  <span className="stat-label">Sensors</span>
                  <span className="stat-value">{quickStats.totalSensors}</span>
                </div>
                <div className="stat-item">
                  <span className="stat-label">Active Alerts</span>
                  <span className="stat-value alert-count">
                    {quickStats.activeAlerts}
                  </span>
                </div>
              </div>
            ) : null}
          </div>

          {selectedZone && (
            <div className="sidebar-section">
              <h3>Selected Zone</h3>
              <div className="zone-info">
                <div className="zone-name">{selectedZone.name}</div>
                <div className="zone-details">
                  <span>Racks: {selectedZone.rack_count}</span>
                  {selectedZone.avg_temperature != null && (
                    <span>Avg Temp: {selectedZone.avg_temperature.toFixed(1)}°C</span>
                  )}
                  {selectedZone.cei != null && (
                    <span>CEI: {selectedZone.cei.toFixed(2)}</span>
                  )}
                </div>
                <button
                  className="view-zone-btn"
                  onClick={() => navigate(`/zones/${selectedZone.id}`)}
                >
                  View Zone Details
                </button>
              </div>
            </div>
          )}

          <div className="sidebar-section">
            <h3>Temperature Legend</h3>
            <ThermalLegend />
          </div>
        </aside>
      </div>
    </div>
  );
};

export default FloorPlanPage;