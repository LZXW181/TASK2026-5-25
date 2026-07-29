import client from './client';

export const getAlerts = async (params = {}) => {
  const { data } = await client.get('/alerts', { params });
  return data;
};

export const acknowledgeAlert = async (id) => {
  const { data } = await client.post(`/alerts/${id}/acknowledge`);
  return data;
};

export const escalateAlert = async (id) => {
  const { data } = await client.post(`/alerts/${id}/escalate`);
  return data;
};

export const resolveAlert = async (id) => {
  const { data } = await client.post(`/alerts/${id}/resolve`);
  return data;
};
