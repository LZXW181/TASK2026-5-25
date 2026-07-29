import './SensorIndicator.css';

const FAHRENHEIT_THRESHOLDS = [
  { max: 77, color: '#22c55e', label: 'Normal' },
  { max: 89.6, color: '#eab308', label: 'Warm' },
  { max: 100.4, color: '#f97316', label: 'Hot' },
  { max: Infinity, color: '#ef4444', label: 'Critical' },
];

const celsiusToFahrenheit = (celsius) => {
  return (celsius * 9) / 5 + 32;
};

const SensorIndicator = ({ temperature, position, onClick, unit = 'F' }) => {
  const displayTemperature = unit === 'C' ? celsiusToFahrenheit(temperature) : temperature;

  const getTemperatureColor = (temp) => {
    if (temp === null || temp === undefined) return '#9ca3af';
    const threshold = FAHRENHEIT_THRESHOLDS.find((t) => temp <= t.max);
    return threshold ? threshold.color : '#9ca3af';
  };

  const getTemperatureLabel = (temp) => {
    if (temp === null || temp === undefined) return 'No Data';
    const threshold = FAHRENHEIT_THRESHOLDS.find((t) => temp <= t.max);
    return threshold ? threshold.label : 'Unknown';
  };

  const color = getTemperatureColor(displayTemperature);
  const label = getTemperatureLabel(displayTemperature);

  return (
    <div
      className="sensor-indicator"
      onClick={onClick}
      style={{ borderColor: color }}
      title={`Position ${position}: ${displayTemperature != null ? `${displayTemperature.toFixed(1)}F (${label})` : 'No data'}`}
    >
      <span className="sensor-position">{position}</span>
      <div className="sensor-temperature" style={{ backgroundColor: `${color}20` }}>
        <span className="temp-value">{displayTemperature != null ? displayTemperature.toFixed(1) : '--'}</span>
        <span className="temp-unit">F</span>
      </div>
      <span className="sensor-label" style={{ color }}>{label}</span>
    </div>
  );
};

export default SensorIndicator;