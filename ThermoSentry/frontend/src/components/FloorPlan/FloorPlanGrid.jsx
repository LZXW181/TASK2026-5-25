import { useState, useEffect } from 'react';
import { getZones } from '../../api/zones';
import ZoneHeatmap from './ZoneHeatmap';
import './FloorPlanGrid.css';

const FloorPlanGrid = ({ facilityId, onZoneSelect, onRackSelect }) => {
  const [zones, setZones] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [selectedZone, setSelectedZone] = useState(null);

  useEffect(() => {
    fetchZones();
  }, [facilityId]);

  const fetchZones = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await getZones(facilityId);
      setZones(data);
    } catch (err) {
      setError(err.message || 'Failed to load zones');
    } finally {
      setLoading(false);
    }
  };

  const handleZoneClick = (zone) => {
    setSelectedZone(zone);
    onZoneSelect?.(zone);
  };

  const handleRackSelect = (rack) => {
    onRackSelect?.(rack);
  };

  const getFacilityStats = () => {
    if (zones.length === 0) return null;

    let totalRacks = 0;
    let totalTemp = 0;
    let totalCei = 0;
    let validTempZones = 0;
    let validCeiZones = 0;

    zones.forEach((zone) => {
      totalRacks += zone.rack_count || 0;
      if (zone.avg_temperature != null) {
        totalTemp += zone.avg_temperature;
        validTempZones++;
      }
      if (zone.cei != null) {
        totalCei += zone.cei;
        validCeiZones++;
      }
    });

    return {
      totalZones: zones.length,
      totalRacks,
      avgTemperature: validTempZones > 0 ? (totalTemp / validTempZones).toFixed(1) : 'N/A',
      avgCei: validCeiZones > 0 ? (totalCei / validCeiZones).toFixed(2) : 'N/A',
    };
  };

  const stats = getFacilityStats();

  if (loading) {
    return (
      <div className="floor-plan-loading">
        <div className="loading-spinner" />
        <span>Loading floor plan...</span>
      </div>
    );
  }

  if (error) {
    return (
      <div className="floor-plan-error">
        <span className="error-icon">!</span>
        <p>{error}</p>
        <button onClick={fetchZones} className="retry-button">
          Retry
        </button>
      </div>
    );
  }

  return (
    <div className="floor-plan-grid">
      <div className="floor-plan-header">
        <h2>Facility Floor Plan</h2>
        {stats && (
          <div className="facility-stats">
            <div className="stat">
              <span className="stat-label">Zones</span>
              <span className="stat-value">{stats.totalZones}</span>
            </div>
            <div className="stat">
              <span className="stat-label">Racks</span>
              <span className="stat-value">{stats.totalRacks}</span>
            </div>
            <div className="stat">
              <span className="stat-label">Avg Temp</span>
              <span className="stat-value">{stats.avgTemperature} C</span>
            </div>
            <div className="stat">
              <span className="stat-label">Avg CEI</span>
              <span className="stat-value">{stats.avgCei}</span>
            </div>
          </div>
        )}
      </div>

      <div className="zones-container">
        {zones.length === 0 ? (
          <div className="no-zones">
            <p>No zones configured for this facility.</p>
          </div>
        ) : (
          <div className="zones-grid">
            {zones.map((zone) => (
              <ZoneHeatmap
                key={zone.id}
                zone={zone}
                isSelected={selectedZone?.id === zone.id}
                onClick={() => handleZoneClick(zone)}
                onRackSelect={handleRackSelect}
              />
            ))}
          </div>
        )}
      </div>

      {selectedZone && (
        <div className="selected-zone-info">
          <h3>{selectedZone.name}</h3>
          <div className="zone-details">
            <span>Racks: {selectedZone.rack_count}</span>
            {selectedZone.avg_temperature != null && (
              <span>Avg: {selectedZone.avg_temperature.toFixed(1)} C</span>
            )}
            {selectedZone.cei != null && (
              <span>CEI: {selectedZone.cei.toFixed(2)}</span>
            )}
          </div>
        </div>
      )}
    </div>
  );
};

export default FloorPlanGrid;
