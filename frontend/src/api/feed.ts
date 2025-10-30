import client from "./client";

export interface Post {
  postId: string;
  userId: string;
  username: string;
  content: string;
  lat: number;
  lng: number;
  distance: number;
  createdAt: number;
  reactions?: Record<string, number>;
  userReaction?: string | null;
}

export const fetchFeed = (lat: number, lng: number, radius = 500, userId?: string) => {
  if(!userId){
    userId = '';
  }
  return client.post<{ posts: Post[] }>('/feed', { lat, lng, radius, userId});
};