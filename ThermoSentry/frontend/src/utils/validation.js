export const required = (value) => {
  if (value === null || value === undefined || value === '') {
    return 'This field is required';
  }
  return null;
};

export const email = (value) => {
  if (!value) return null;
  const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return regex.test(value) ? null : 'Invalid email address';
};

export const minLength = (min) => (value) => {
  if (!value) return null;
  return value.length >= min ? null : `Minimum ${min} characters required`;
};

export const maxLength = (max) => (value) => {
  if (!value) return null;
  return value.length <= max ? null : `Maximum ${max} characters allowed`;
};

export const password = (value) => {
  if (!value) return null;
  const errors = [];
  if (value.length < 8) errors.push('at least 8 characters');
  if (!/[A-Z]/.test(value)) errors.push('one uppercase letter');
  if (!/[a-z]/.test(value)) errors.push('one lowercase letter');
  if (!/[0-9]/.test(value)) errors.push('one number');
  return errors.length > 0 ? `Password must contain ${errors.join(', ')}` : null;
};

export const number = (value) => {
  if (value === null || value === undefined || value === '') return null;
  return isNaN(Number(value)) ? 'Must be a valid number' : null;
};

export const positiveNumber = (value) => {
  if (value === null || value === undefined || value === '') return null;
  const num = Number(value);
  return !isNaN(num) && num > 0 ? null : 'Must be a positive number';
};

export const range = (min, max) => (value) => {
  if (value === null || value === undefined || value === '') return null;
  const num = Number(value);
  if (isNaN(num)) return 'Must be a valid number';
  return num >= min && num <= max ? null : `Must be between ${min} and ${max}`;
};

export const validateForm = (values, rules) => {
  const errors = {};
  for (const field in rules) {
    const fieldRules = Array.isArray(rules[field]) ? rules[field] : [rules[field]];
    for (const rule of fieldRules) {
      const error = rule(values[field]);
      if (error) {
        errors[field] = error;
        break;
      }
    }
  }
  return { isValid: Object.keys(errors).length === 0, errors };
};
