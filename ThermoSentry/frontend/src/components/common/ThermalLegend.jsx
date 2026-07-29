import './ThermalLegend.css';

const LEGEND_ITEMS = [
  { color: '#3b82f6', label: 'Cold', range: '< 18°C' },
  { color: '#22c55e', label: 'Normal', range: '18-22°C' },
  { color: '#eab308', label: 'Warm', range: '22-27°C' },
  { color: '#f97316', label: 'Hot', range: '27-32°C' },
  { color: '#ef4444', label: 'Critical', range: '> 32°C' },
];

const ThermalLegend = ({ compact = false, showRange = true }) => {
  if (compact) {
    return (
      <div className="thermal-legend compact">
        {LEGEND_ITEMS.map((item) => (
          <div key={item.label} className="legend-item">
            <span
              className="legend-color"
              style={{ backgroundColor: item.color }}
            />
            <span className="legend-label">{item.label}</span>
          </div>
        ))}
      </div>
    );
  }

  return (
    <div className="thermal-legend">
      <h4 className="legend-title">Temperature Legend</h4>
      <div className="legend-items">
        {LEGEND_ITEMS.map((item) => (
          <div key={item.label} className="legend-item">
            <span
              className="legend-color"
              style={{ backgroundColor: item.color }}
            />
            <span className="legend-label">{item.label}</span>
            {showRange && <span className="legend-range">{item.range}</span>}
          </div>
        ))}
      </div>
    </div>
  );
};

export default ThermalLegend;