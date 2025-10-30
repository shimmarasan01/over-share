import client from "./client";

export const login = (username: string, password: string) =>
  client.post("/login", { username, password });

export const register = (username: string, password: string) =>
  client.post("/createUser", { username, password });
