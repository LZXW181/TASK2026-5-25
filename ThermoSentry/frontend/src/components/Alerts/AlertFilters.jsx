import { useState, useEffect } from 'react';

const AlertFilters = ({ filters, onFilterChange }) => {
  const [localFilters, setLocalFilters] = useState(filters);

  useEffect(() => {
    setLocalFilters(filters);
  }, [filters]);

  const handleChange = (key, value) => {
    const newFilters = { ...localFilters, [key]: value };
    setLocalFilters(newFilters);
    onFilterChange(newFilters);
  };

  const handleClearFilters = () => {
    const clearedFilters = {
      status: '',
      severity: '',
      startDate: '',
      endDate: '',
    };
    setLocalFilters(clearedFilters);
    onFilterChange(clearedFilters);
  };

  const hasActiveFilters = localFilters.status || localFilters.severity || localFilters.startDate || localFilters.endDate;

  return (
    <div className="alert-filters">
      <div className="filter-group">
        <label htmlFor="status-filter">Status</label>
        <select
          id="status-filter"
          value={localFilters.status}
          onChange={(e) => handleChange('status', e.target.value)}
        >
          <option value="">All Statuses</option>
          <option value="active">Active</option>
          <option value="acknowledged">Acknowledged</option>
          <option value="escalated">Escalated</option>
          <option value="resolved">Resolved</option>
        </select>
      </div>

      <div className="filter-group">
        <label htmlFor="severity-filter">Severity</label>
        <select
          id="severity-filter"
          value={localFilters.severity}
          onChange={(e) => handleChange('severity', e.target.value)}
        >
          <option value="">All Severities</option>
          <option value="critical">Critical</option>
          <option value="warning">Warning</option>
          <option value="info">Info</option>
        </select>
      </div>

      <div className="filter-group">
        <label htmlFor="start-date">From</label>
        <input
          type="datetime-local"
          id="start-date"
          value={localFilters.startDate}
          onChange={(e) => handleChange('startDate', e.target.value)}
        />
      </div>

      <div className="filter-group">
        <label htmlFor="end-date">To</label>
        <input
          type="datetime-local"
          id="end-date"
          value={localFilters.endDate}
          onChange={(e) => handleChange('endDate', e.target.value)}
        />
      </div>

      {hasActiveFilters && (
        <button className="clear-filters-btn" onClick={handleClearFilters}>
          Clear Filters
        </button>
      )}
    </div>
  );
};

export default AlertFilters;
