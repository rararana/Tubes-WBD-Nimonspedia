import { createContext, useContext, useEffect, useState, useRef } from "react";
import { io } from "socket.io-client";
import { useAuth } from "./AuthContext";

const SocketContext = createContext(null);

export function SocketProvider({ children }) {
  const [socket, setSocket] = useState(null);
  const [connected, setConnected] = useState(false);
  const { user } = useAuth();
  const socketRef = useRef(null);
  const userIdRef = useRef(null);

  useEffect(() => {
    const currentUserId = user?.user_id; // FIX: Should be user_id, not id

    // If user logs out
    if (!user) {
      console.log("[SocketContext] User logged out, disconnecting socket");
      if (socketRef.current) {
        socketRef.current.disconnect();
        socketRef.current = null;
        setSocket(null);
        setConnected(false);
      }
      userIdRef.current = null;
      return;
    }

    // If same user ID and socket exists, ensure state is set
    if (currentUserId === userIdRef.current && socketRef.current) {
      console.log("[SocketContext] Same user, socket already exists. Connected:", socketRef.current.connected);
      if (!socket) {
        console.log("[SocketContext] Re-setting socket state");
        setSocket(socketRef.current);
      }
      // Ensure connected state is accurate
      setConnected(socketRef.current.connected);
      return;
    }

    // Clean up old socket if user changed
    if (socketRef.current && currentUserId !== userIdRef.current) {
      console.log("[SocketContext] User changed, cleaning up old socket");
      socketRef.current.disconnect();
      socketRef.current = null;
    }

    console.log("[SocketContext] Creating WebSocket for user:", currentUserId);
    userIdRef.current = currentUserId;

    const newSocket = io(import.meta.env.VITE_WS_URL || "http://localhost:80", {
      path: "/ws/socket.io",
      withCredentials: true,
      reconnection: true,
      reconnectionAttempts: 5,
      reconnectionDelay: 1000,
      reconnectionDelayMax: 5000,
      timeout: 10000,
    });

    socketRef.current = newSocket;

    newSocket.on("connect", () => {
      console.log("[SocketContext] ✓ WebSocket connected, ID:", newSocket.id);
      setConnected(true);
    });

    newSocket.on("authenticated", (data) => {
      console.log("[SocketContext] ✓ Authenticated as:", data.userName, `(${data.role})`);
    });

    newSocket.on("disconnect", (reason) => {
      console.log("[SocketContext] ✗ WebSocket disconnected, reason:", reason);
      setConnected(false);

      // Auto-reconnect on certain disconnect reasons
      if (reason === "io server disconnect") {
        // Server disconnected the socket, try to reconnect
        console.log("[SocketContext] ⟳ Attempting to reconnect...");
        newSocket.connect();
      }
    });

    newSocket.on("reconnect", (attemptNumber) => {
      console.log("[SocketContext] ✓ Reconnected after", attemptNumber, "attempts");
      setConnected(true);
    });

    newSocket.on("reconnect_attempt", (attemptNumber) => {
      console.log("[SocketContext] ⟳ Reconnection attempt", attemptNumber);
    });

    newSocket.on("reconnect_error", (error) => {
      console.error("[SocketContext] ✗ Reconnection error:", error.message);
    });

    newSocket.on("reconnect_failed", () => {
      console.error("[SocketContext] ✗ Reconnection failed after all attempts");
      setConnected(false);
    });

    newSocket.on("connect_error", (error) => {
      console.error("[SocketContext] ✗ WebSocket connection error:", error.message);
      setConnected(false);
    });

    // Handle heartbeat/ping-pong for keep-alive
    newSocket.on("ping", (data) => {
      // Respond to server ping to keep connection alive
      newSocket.emit("pong", { timestamp: Date.now() });
    });

    console.log("[SocketContext] Setting socket state, socket ID:", newSocket.id);
    setSocket(newSocket);

    return () => {
      console.log("[SocketContext] Component unmounting, cleanup socket");
      if (socketRef.current) {
        socketRef.current.disconnect();
        socketRef.current = null;
      }
    };
  }, [user?.user_id]); // Only reconnect when user ID changes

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
