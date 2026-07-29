import client from './client';

export const getRacks = async (zoneId) => {
  const { data } = await client.get('/racks', { params: { zone_id: zoneId } });
  return data;
};

export const getRack = async (id) => {
  const { data } = await client.get(`/racks/${id}`);
  return data;
};

export const getRackElevation = async (id) => {
  const { data } = await client.get(`/racks/${id}/elevation`);
  return data;
};
