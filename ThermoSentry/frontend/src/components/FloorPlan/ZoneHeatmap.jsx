import { useState } from 'react';
import { interpolateTemperatureColor, getCEIColor, getCEILabel } from '../../utils/thermal';
import RackCell from './RackCell';
import './ZoneHeatmap.css';

const HOTSPOT_THRESHOLD = 38;

const ZoneHeatmap = ({ zone, isSelected, onClick, onRackSelect }) => {
  const [expanded, setExpanded] = useState(false);
  const [racks, setRacks] = useState(null);
  const [loading, setLoading] = useState(false);

  const hasHotspot = zone.racks?.some((rack) => rack.temperature > HOTSPOT_THRESHOLD);

  const handleClick = () => {
    setExpanded(!expanded);
    onClick?.();

    if (!expanded && !racks && zone.racks) {
      setRacks(zone.racks);
    }
  };

  const handleRackClick = (rack) => {
    onRackSelect?.(rack);
  };

  const avgTemp = zone.avg_temperature;
  const bgColor = avgTemp != null ? interpolateTemperatureColor(avgTemp) : '#f3f4f6';
  const ceiColor = getCEIColor(zone.cei);

  return (
    <div
      className={`zone-heatmap ${isSelected ? 'selected' : ''} ${expanded ? 'expanded' : ''}`}
      onClick={handleClick}
      style={{ borderColor: bgColor }}
    >
      <div className="zone-header">
        <div className="zone-title">
          <span className="zone-name">{zone.name}</span>
          {hasHotspot && (
            <span className="hotspot-indicator" title="Hotspot detected">
              !
            </span>
          )}
        </div>
        <div className="zone-stats">
          <span className="rack-count">{zone.rack_count} racks</span>
        </div>
      </div>

      <div className="zone-temperature" style={{ backgroundColor: bgColor }}>
        <span className="temp-value">
          {avgTemp != null ? `${avgTemp.toFixed(1)}` : '--'}
        </span>
        <span className="temp-unit">C</span>
      </div>

      {zone.cei != null && (
        <div className="zone-cei" style={{ color: ceiColor }}>
          <span className="cei-label">CEI</span>
          <span className="cei-value">{zone.cei.toFixed(2)}</span>
          <span className="cei-status">{getCEILabel(zone.cei)}</span>
        </div>
      )}

      {expanded && racks && (
        <div className="racks-grid">
          {racks.map((rack) => (
            <RackCell
              key={rack.id}
              rack={rack}
              onClick={() => handleRackClick(rack)}
            />
          ))}
        </div>
      )}

      <div className="zone-expand-hint">
        {expanded ? 'Click to collapse' : 'Click to expand'}
      </div>
    </div>
  );
};

export default ZoneHeatmap;
