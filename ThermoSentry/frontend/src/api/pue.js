import client from './client';

export const calculatePUE = async (totalPower, itPower) => {
  const { data } = await client.post('/pue/calculate', {
    total_facility_power: totalPower,
    it_equipment_power: itPower,
  });
  return data;
};
