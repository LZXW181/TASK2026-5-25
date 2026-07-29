import client from './client';

export const getSensorReadings = async (sensorId, params = {}) => {
  const { data } = await client.get(`/sensors/${sensorId}/readings`, { params });
  return data;
};
