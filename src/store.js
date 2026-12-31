// Penyimpanan data ESP. Di Netlify diganti Netlify Blobs, di lokal cukup memori.
const memory = new Map();
let backend = {
  get: async key => memory.get(key) ?? null,
  set: async (key, value) => { memory.set(key, value); }
};
export const useStore = custom => { backend = custom; };
export const store = {
  get: key => backend.get(key),
  set: (key, value) => backend.set(key, value)
};
