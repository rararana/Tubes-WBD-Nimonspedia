import { useState, useEffect } from "react";
import { useSocket } from "../../context/SocketContext";
import { useAuth } from "../../context/AuthContext";
import { nodeApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./ChatPage.css";

export default function ChatPage() {
  const { socket, connected } = useSocket();
  const { user } = useAuth();
  const [rooms, setRooms] = useState([]);
  const [selectedRoom, setSelectedRoom] = useState(null);
  const [messages, setMessages] = useState([]);
  const [newMessage, setNewMessage] = useState("");
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadChatRooms();
  }, []);

  useEffect(() => {
    if (!socket || !selectedRoom) return;

    // Join chat room
    socket.emit("chat:join", {
      storeId: selectedRoom.store_id,
      buyerId: selectedRoom.buyer_id,
    });

    // Listen for chat history
    socket.on("chat:history", (history) => {
      setMessages(history);
    });

    // Listen for new messages
    socket.on("chat:newMessage", (message) => {
      setMessages((prev) => [...prev, message]);
    });

    // Listen for typing indicator
    socket.on("chat:userTyping", ({ userName, isTyping }) => {
      // Handle typing indicator UI
    });

    return () => {
      socket.emit("chat:leave", {
        storeId: selectedRoom.store_id,
        buyerId: selectedRoom.buyer_id,
      });
      socket.off("chat:history");
      socket.off("chat:newMessage");
      socket.off("chat:userTyping");
    };
  }, [socket, selectedRoom]);

  const loadChatRooms = async () => {
    try {
      const response = await nodeApi.get("/chat/rooms");
      setRooms(response.data.rooms);
    } catch (error) {
      console.error("Failed to load chat rooms:", error);
    } finally {
      setLoading(false);
    }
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

    setNewMessage("");
  };

  if (loading) {
    return <div>Loading...</div>;
  }

  return (
    <div className="chat-page">
      <Navbar />

      <div className="chat-container">
        {/* Chat rooms list */}
        <div className="chat-rooms">
          <h2>Chats</h2>
          {rooms.length === 0 ? (
            <p>No chat rooms yet</p>
          ) : (
            rooms.map((room) => (
              <div
                key={`${room.store_id}-${room.buyer_id}`}
                className={`chat-room-item ${selectedRoom?.store_id === room.store_id ? "active" : ""}`}
                onClick={() => setSelectedRoom(room)}
              >
                <div className="room-name">{user.role === "BUYER" ? room.store_name : room.buyer_name}</div>
                {room.unread_count > 0 && <span className="unread-badge">{room.unread_count}</span>}
              </div>
            ))
          )}
        </div>

        {/* Chat messages */}
        <div className="chat-messages">
          {!selectedRoom ? (
            <div className="no-chat-selected">Select a chat to start messaging</div>
          ) : (
            <>
              <div className="chat-header">
                <h3>{user.role === "BUYER" ? selectedRoom.store_name : selectedRoom.buyer_name}</h3>
                <span className={`connection-status ${connected ? "connected" : "disconnected"}`}>
                  {connected ? "● Connected" : "○ Disconnected"}
                </span>
              </div>

              <div className="messages-container">
                {messages.map((msg) => (
                  <div
                    key={msg.message_id}
                    className={`message ${msg.sender_id === user.user_id ? "sent" : "received"}`}
                  >
                    <div className="message-content">
                      {msg.message_type === "text" && <p>{msg.content}</p>}
                      {msg.message_type === "image" && <img src={msg.content} alt="Shared image" />}
                      {msg.message_type === "item_preview" && (
                        <div className="item-preview">
                          <p>Product: {msg.product_name}</p>
                        </div>
                      )}
                    </div>
                    <div className="message-time">{new Date(msg.created_at).toLocaleTimeString()}</div>
                  </div>
                ))}
              </div>

              <form className="message-input" onSubmit={sendMessage}>
                <input
                  type="text"
                  value={newMessage}
                  onChange={(e) => setNewMessage(e.target.value)}
                  placeholder="Type a message..."
                  disabled={!connected}
                />
                <button type="submit" disabled={!connected || !newMessage.trim()}>
                  Send
                </button>
              </form>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
