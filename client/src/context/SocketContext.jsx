import { createContext, useContext, useEffect, useState } from "react";
import { io } from "socket.io-client";
import { useAuth } from "./AuthContext";

const SocketContext = createContext(null);

export function SocketProvider({ children }) {
  const [socket, setSocket] = useState(null);
  const [connected, setConnected] = useState(false);
  const { user } = useAuth();

  useEffect(() => {
    if (!user) {
      if (socket) {
        socket.disconnect();
        setSocket(null);
        setConnected(false);
      }
      return;
    }

    // Get session token (PHPSESSID cookie)
    const sessionToken = document.cookie
      .split("; ")
      .find((row) => row.startsWith("PHPSESSID="))
      ?.split("=")[1];

    if (!sessionToken) return;

    const newSocket = io(import.meta.env.VITE_WS_URL || "http://localhost:80", {
      path: "/ws/socket.io",
      auth: {
        token: sessionToken,
      },
      withCredentials: true,
    });

    newSocket.on("connect", () => {
      console.log("WebSocket connected");
      setConnected(true);
    });

    newSocket.on("disconnect", () => {
      console.log("WebSocket disconnected");
      setConnected(false);
    });

    newSocket.on("connect_error", (error) => {
      console.error("WebSocket connection error:", error);
    });

    setSocket(newSocket);

    return () => {
      newSocket.disconnect();
    };
  }, [user]);

  const value = {
    socket,
    connected,
  };

  return <SocketContext.Provider value={value}>{children}</SocketContext.Provider>;
}

export function useSocket() {
  const context = useContext(SocketContext);
  if (!context) {
    throw new Error("useSocket must be used within SocketProvider");
  }
  return context;
}
