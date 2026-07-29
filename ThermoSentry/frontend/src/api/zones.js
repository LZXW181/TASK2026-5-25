import client from './client';

export const getZones = async (facilityId) => {
  const params = facilityId ? { facility_id: facilityId } : {};
  const { data } = await client.get('/zones', { params });
  return data;
};

export const getZone = async (id) => {
  const { data } = await client.get(`/zones/${id}`);
  return data;
};

export const updateZone = async (id, zoneData) => {
  const { data } = await client.put(`/zones/${id}`, zoneData);
  return data;
};

export const getZoneHeatmap = async (id) => {
  const { data } = await client.get(`/zones/${id}/heatmap`);
  return data;
};
