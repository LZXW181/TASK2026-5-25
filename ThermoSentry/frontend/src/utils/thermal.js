const THERMAL_THRESHOLDS = [
  { max: 18, color: '#3b82f6', label: 'Cold' },
  { max: 22, color: '#22c55e', label: 'Normal' },
  { max: 27, color: '#eab308', label: 'Warm' },
  { max: 32, color: '#f97316', label: 'Hot' },
  { max: Infinity, color: '#ef4444', label: 'Critical' },
];

export const getThermalColor = (temperature) => {
  if (temperature === null || temperature === undefined) return '#9ca3af';
  const threshold = THERMAL_THRESHOLDS.find((t) => temperature <= t.max);
  return threshold ? threshold.color : '#9ca3af';
};

export const getThermalLabel = (temperature) => {
  if (temperature === null || temperature === undefined) return 'No Data';
  const threshold = THERMAL_THRESHOLDS.find((t) => temperature <= t.max);
  return threshold ? threshold.label : 'Unknown';
};

export const getThermalGradient = (temperature) => {
  const color = getThermalColor(temperature);
  return {
    backgroundColor: `${color}20`,
    borderColor: color,
    color,
  };
};

export const interpolateTemperatureColor = (temp, min = 15, max = 40) => {
  const ratio = Math.max(0, Math.min(1, (temp - min) / (max - min)));
  const r = Math.round(255 * ratio);
  const b = Math.round(255 * (1 - ratio));
  const g = Math.round(100 * (1 - Math.abs(ratio - 0.5) * 2));
  return `rgb(${r}, ${g}, ${b})`;
};

export const CEI_THRESHOLDS = [
  { min: 0.8, label: 'Excellent', color: '#22c55e' },
  { min: 0.6, label: 'Good', color: '#eab308' },
  { min: 0.4, label: 'Fair', color: '#f97316' },
  { min: 0, label: 'Poor', color: '#ef4444' },
];

export const getCEIColor = (cei) => {
  if (cei === null || cei === undefined) return '#9ca3af';
  const threshold = CEI_THRESHOLDS.find((t) => cei >= t.min);
  return threshold ? threshold.color : '#9ca3af';
};

export const getCEILabel = (cei) => {
  if (cei === null || cei === undefined) return 'No Data';
  const threshold = CEI_THRESHOLDS.find((t) => cei >= t.min);
  return threshold ? threshold.label : 'Unknown';
};
