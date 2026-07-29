import { format, formatDistanceToNow, parseISO } from 'date-fns';

export const formatDate = (dateStr) => {
  if (!dateStr) return 'N/A';
  const date = typeof dateStr === 'string' ? parseISO(dateStr) : dateStr;
  return format(date, 'MMM dd, yyyy');
};

export const formatDateTime = (dateStr) => {
  if (!dateStr) return 'N/A';
  const date = typeof dateStr === 'string' ? parseISO(dateStr) : dateStr;
  return format(date, 'MMM dd, yyyy HH:mm');
};

export const formatTime = (dateStr) => {
  if (!dateStr) return 'N/A';
  const date = typeof dateStr === 'string' ? parseISO(dateStr) : dateStr;
  return format(date, 'HH:mm:ss');
};

export const formatRelativeTime = (dateStr) => {
  if (!dateStr) return 'N/A';
  const date = typeof dateStr === 'string' ? parseISO(dateStr) : dateStr;
  return formatDistanceToNow(date, { addSuffix: true });
};

export const formatTemperature = (temp, decimals = 1) => {
  if (temp === null || temp === undefined) return 'N/A';
  return `${Number(temp).toFixed(decimals)}\u00B0C`;
};

export const formatHumidity = (humidity, decimals = 1) => {
  if (humidity === null || humidity === undefined) return 'N/A';
  return `${Number(humidity).toFixed(decimals)}%`;
};

export const formatAirflow = (velocity, decimals = 1) => {
  if (velocity === null || velocity === undefined) return 'N/A';
  return `${Number(velocity).toFixed(decimals)} m/s`;
};

export const formatCEI = (cei, decimals = 2) => {
  if (cei === null || cei === undefined) return 'N/A';
  return Number(cei).toFixed(decimals);
};

export const formatPUE = (pue, decimals = 2) => {
  if (pue === null || pue === undefined) return 'N/A';
  return Number(pue).toFixed(decimals);
};

export const formatNumber = (num, decimals = 0) => {
  if (num === null || num === undefined) return 'N/A';
  return Number(num).toLocaleString(undefined, {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  });
};

export const formatFileSize = (bytes) => {
  if (bytes === null || bytes === undefined) return 'N/A';
  const units = ['B', 'KB', 'MB', 'GB'];
  let unitIndex = 0;
  let size = bytes;
  while (size >= 1024 && unitIndex < units.length - 1) {
    size /= 1024;
    unitIndex++;
  }
  return `${size.toFixed(1)} ${units[unitIndex]}`;
};
