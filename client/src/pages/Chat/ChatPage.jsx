import { useState, useEffect } from "react";
import { useSocket } from "../../context/SocketContext";
import { useAuth } from "../../context/AuthContext";
import { nodeApi, phpApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./ChatPage.css";

export default function ChatPage() {
  const { socket, connected } = useSocket();
  const { user, loading, isAuthenticated } = useAuth();

  // Data Chat
  const [rooms, setRooms] = useState([]);
  const [selectedRoom, setSelectedRoom] = useState(null);
  const [messages, setMessages] = useState([]);
  const [newMessage, setNewMessage] = useState("");
  const [roomsLoading, setRoomsLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [storeList, setStoreList] = useState([]);
  const [storesLoading, setStoresLoading] = useState(false);

  // Redirect if not authenticated
  useEffect(() => {
    if (!loading && !isAuthenticated) {
      console.log("Not authenticated, redirecting to login...");
      window.location.href = "/login.php";
    }
  }, [loading, isAuthenticated]);

  // Load chat rooms when authenticated
  useEffect(() => {
    if (isAuthenticated && user) {
      loadChatRooms();
    }
  }, [isAuthenticated, user]);

  // Socket listeners
  useEffect(() => {
    if (!socket || !selectedRoom) return;

    socket.emit("chat:join", {
      storeId: selectedRoom.store_id,
      buyerId: selectedRoom.buyer_id,
    });

    socket.on("chat:history", (history) => setMessages(history));
    socket.on("chat:newMessage", (message) =>
      setMessages((prev) => [...prev, message])
    );

    return () => {
      socket.emit("chat:leave", {
        storeId: selectedRoom.store_id,
        buyerId: selectedRoom.buyer_id,
      });
      socket.off("chat:history");
      socket.off("chat:newMessage");
    };
  }, [socket, selectedRoom]);

  const loadChatRooms = async () => {
    try {
      setRoomsLoading(true);
      const response = await nodeApi.get("/chat/rooms");
      setRooms(response.data.rooms);
    } catch (error) {
      console.error("Failed load rooms:", error);
      // If error is 401, session might be invalid
      if (error.response?.status === 401) {
        window.location.href = "/login.php";
      }
    } finally {
      setRoomsLoading(false);
    }
  };

  const handleOpenNewChat = async () => {
    setShowModal(true);
    setStoresLoading(true);
    try {
      const response = await phpApi.get("/stores/list");
      console.log("Stores loaded:", response.data.data);
      setStoreList(response.data.data);
    } catch (error) {
      console.error("Failed load stores:", error);
      if (error.response?.status === 401) {
        alert("Session expired. Please login again.");
        window.location.href = "/login.php";
      } else {
        alert("Failed to load stores. Please try again.");
      }
    } finally {
      setStoresLoading(false);
    }
  };

  const handleSelectStoreFromModal = (targetStore) => {
    const existingRoom = rooms.find((r) => r.store_id === targetStore.store_id);

    if (existingRoom) {
      setSelectedRoom(existingRoom);
    } else {
      // Create temp room (Optimistic UI)
      const tempRoom = {
        store_id: targetStore.store_id,
        store_name: targetStore.store_name,
        buyer_id: user.user_id,
        buyer_name: user.name,
        unread_count: 0,
      };
      setSelectedRoom(tempRoom);
      setMessages([]);
    }

    setShowModal(false);
  };

  const sendMessage = (e) => {
    e.preventDefault();
    if (!newMessage.trim() || !socket || !selectedRoom) return;

    socket.emit("chat:sendMessage", {
      storeId: selectedRoom.store_id,
      buyerId: selectedRoom.buyer_id,
      messageType: "text",
      content: newMessage.trim(),
    });

    // Refresh rooms list if this is a new chat
    const isNewRoom = !rooms.find((r) => r.store_id === selectedRoom.store_id);
    if (isNewRoom) {
      setTimeout(() => loadChatRooms(), 1000);
    }

    setNewMessage("");
  };

  // Show loading while checking authentication
  if (loading) {
    return (
      <div
        style={{
          display: "flex",
          justifyContent: "center",
          alignItems: "center",
          height: "100vh",
          fontSize: "18px",
        }}
      >
        Checking authentication...
      </div>
    );
  }

  // Don't render if not authenticated (will redirect)
  if (!isAuthenticated || !user) {
    return null;
  }

  if (roomsLoading) {
    return (
      <div
        style={{
          display: "flex",
          justifyContent: "center",
          alignItems: "center",
          height: "100vh",
          fontSize: "18px",
        }}
      >
        Loading chats...
      </div>
    );
  }

  return (
    <div className="chat-page">
      <Navbar />

      <div className="chat-container">
        {/* SIDEBAR */}
        <div className="chat-rooms">
          <div className="rooms-header">
            <h2>Chats</h2>
            {/* Show + button only for Buyer */}
            {user.role === "BUYER" && (
              <button
                className="btn-new-chat"
                onClick={handleOpenNewChat}
                title="Mulai Chat Baru"
              >
                +
              </button>
            )}
          </div>

          {rooms.length === 0 ? (
            <div className="empty-state-sidebar">
              <p>Belum ada chat</p>
              {user.role === "BUYER" && (
                <button className="btn-link" onClick={handleOpenNewChat}>
                  Cari Toko
                </button>
              )}
            </div>
          ) : (
            <div className="rooms-list">
              {rooms.map((room) => (
                <div
                  key={`${room.store_id}-${room.buyer_id}`}
                  className={`chat-room-item ${
                    selectedRoom?.store_id === room.store_id ? "active" : ""
                  }`}
                  onClick={() => setSelectedRoom(room)}
                >
                  <div className="room-name">
                    {user.role === "BUYER" ? room.store_name : room.buyer_name}
                  </div>
                  {room.unread_count > 0 && (
                    <span className="unread-badge">{room.unread_count}</span>
                  )}
                </div>
              ))}
            </div>
          )}
        </div>

        {/* MAIN PANEL */}
        <div className="chat-messages">
          {!selectedRoom ? (
            <div className="no-chat-selected">
              <p>Pilih chat atau mulai percakapan baru</p>
              {user.role === "BUYER" && (
                <button className="btn-primary" onClick={handleOpenNewChat}>
                  Mulai Chat Baru
                </button>
              )}
            </div>
          ) : (
            <>
              <div className="chat-header">
                <h3>
                  {user.role === "BUYER"
                    ? selectedRoom.store_name
                    : selectedRoom.buyer_name}
                </h3>
                <span
                  className={`connection-status ${
                    connected ? "connected" : "disconnected"
                  }`}
                >
                  {connected ? "● Connected" : "○ Disconnected"}
                </span>
              </div>

              <div className="messages-container">
                {messages.length === 0 && (
                  <div className="empty-messages-placeholder">
                    <p>
                      Mulai percakapan dengan{" "}
                      {user.role === "BUYER"
                        ? selectedRoom.store_name
                        : selectedRoom.buyer_name}
                    </p>
                  </div>
                )}
                {messages.map((msg) => (
                  <div
                    key={msg.message_id || Math.random()}
                    className={`message ${
                      msg.sender_id === user.user_id ? "sent" : "received"
                    }`}
                  >
                    <div className="message-content">
                      <p>{msg.content}</p>
                    </div>
                    <div className="message-time">
                      {msg.created_at
                        ? new Date(msg.created_at).toLocaleTimeString()
                        : "Just now"}
                    </div>
                  </div>
                ))}
              </div>

              <form className="message-input" onSubmit={sendMessage}>
                <input
                  type="text"
                  value={newMessage}
                  onChange={(e) => setNewMessage(e.target.value)}
                  placeholder="Ketik pesan..."
                  disabled={!connected}
                />
                <button
                  type="submit"
                  disabled={!connected || !newMessage.trim()}
                >
                  Kirim
                </button>
              </form>
            </>
          )}
        </div>
      </div>

      {/* MODAL */}
      {showModal && (
        <div className="modal-overlay" onClick={() => setShowModal(false)}>
          <div className="modal-content" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Pilih Toko</h3>
              <button className="btn-close" onClick={() => setShowModal(false)}>
                &times;
              </button>
            </div>

            <div className="store-list">
              {storesLoading ? (
                <p style={{ textAlign: "center", padding: "20px" }}>
                  Loading stores...
                </p>
              ) : storeList.length === 0 ? (
                <p style={{ textAlign: "center", padding: "20px" }}>
                  Tidak ada toko ditemukan
                </p>
              ) : (
                storeList.map((store) => (
                  <div
                    key={store.store_id}
                    className="store-item"
                    onClick={() => handleSelectStoreFromModal(store)}
                  >
                    <div className="store-avatar-placeholder">
                      {store.store_logo_path ? (
                        <img
                          src={store.store_logo_path}
                          alt={store.store_name}
                          style={{
                            width: "100%",
                            height: "100%",
                            objectFit: "cover",
                            borderRadius: "50%",
                          }}
                        />
                      ) : (
                        <div
                          style={{
                            width: "100%",
                            height: "100%",
                            backgroundColor: "#e0e0e0",
                            borderRadius: "50%",
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "center",
                            fontSize: "20px",
                            fontWeight: "bold",
                            color: "#666",
                          }}
                        >
                          {store.store_name.charAt(0).toUpperCase()}
                        </div>
                      )}
                    </div>
                    <div>
                      <strong>{store.store_name}</strong>
                      {store.store_description && (
                        <p
                          style={{
                            margin: "4px 0 0 0",
                            fontSize: "12px",
                            color: "#666",
                          }}
                        >
                          {store.store_description.length > 50
                            ? store.store_description.substring(0, 50) + "..."
                            : store.store_description}
                        </p>
                      )}
                    </div>
                  </div>
                ))
              )}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
