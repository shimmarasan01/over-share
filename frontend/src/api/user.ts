import client from "./client";

export const fetchUser = (userId: string) => client.get(`/getUser/${userId}`);

export const fetchUserHistory = (userId: string, lat: number, lng: number, radius = 500) => {
  return client.post(`/user/${userId}`, { lat, lng, radius });
};

export const updateUser = (userId: string, data: any) =>
  client.post(`/updateUser/${userId}`, data);