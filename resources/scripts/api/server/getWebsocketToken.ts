import http from '@/api/http';

interface Response {
    token: string;
    socket: string;
}

export default async (server: string, signal?: AbortSignal): Promise<Response> => {
    const { data } = await http.get<{ data: Response }>(`/api/client/servers/${server}/websocket`, { signal });
    return data.data;
};
