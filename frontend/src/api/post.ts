import client from "./client";

export const createPost = async (data: {
  userId: string,
  content: string;
  lat: number;
  lng: number;
}) => {
  return client.post("/createPost", {
    userId: data.userId,
    content: data.content,
    lat: data.lat,
    lng: data.lng
  });
};

export const toggleReaction = (postId: string, reactionType: string, userId: string) => {
  return client.post("/toggleReaction", { postId, reactionType, userId });
};