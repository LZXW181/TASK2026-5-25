import client from './client';

export const importReadings = async (csvContent) => {
  const { data } = await client.post('/readings/import', csvContent, {
    headers: { 'Content-Type': 'text/csv' },
  });
  return data;
};

export const getReadingTrend = async (sensorId, startDate, endDate) => {
  const { data } = await client.get('/readings/trend', {
    params: { sensor_id: sensorId, start_date: startDate, end_date: endDate },
  });
  return data;
};
