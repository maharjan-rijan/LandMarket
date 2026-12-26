export const SQM_PER_AANA = 31.7961; // 1 ropani = 16 aana
export const SQM_PER_DHUR = 16.9316; // 1 bigha = 20 kattha = 400 dhur

const round = (n) => Math.round(n * 100) / 100;

export const hillToSqm = ({ ropani = 0, aana = 0, paisa = 0, dam = 0 }) =>
  (ropani * 16 + +aana + paisa / 4 + dam / 16) * SQM_PER_AANA;

export const teraiToSqm = ({ bigha = 0, kattha = 0, dhur = 0 }) =>
  (bigha * 400 + kattha * 20 + +dhur) * SQM_PER_DHUR;

export function sqmToHill(sqm) {
  let dams = round((sqm / SQM_PER_AANA) * 16);
  const ropani = Math.floor(dams / 256); dams -= ropani * 256;
  const aana = Math.floor(dams / 16); dams -= aana * 16;
  const paisa = Math.floor(dams / 4);
  return { ropani, aana, paisa, dam: round(dams - paisa * 4) };
}

export function sqmToTerai(sqm) {
  let dhurs = round(sqm / SQM_PER_DHUR);
  const bigha = Math.floor(dhurs / 400); dhurs -= bigha * 400;
  const kattha = Math.floor(dhurs / 20);
  return { bigha, kattha, dhur: round(dhurs - kattha * 20) };
}
