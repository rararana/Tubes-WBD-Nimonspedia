import { useState, useEffect, useRef } from "react";
import { useSocket } from "../../context/SocketContext";
import { useAuth } from "../../context/AuthContext";
import { nodeApi, phpApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./ChatPage.css";
import ProductAttachment from "../../components/common/ProductAttachment";
import ProductMessage from "../../components/common/ProductMessage";

// --- Helper Functions ---
const formatRelativeTime = (dateString) => {
  if (!dateString) return "";
  const date = new Date(dateString);
  const now = new Date();
  const diffInSeconds = Math.floor((now - date) / 1000);

  if (diffInSeconds < 60) return "Baru saja";
  if (diffInSeconds < 3600)
    return `${Math.floor(diffInSeconds / 60)} menit lalu`;
  if (diffInSeconds < 86400) {
    const hours = Math.floor(diffInSeconds / 3600);
    return `${hours} jam lalu`;
  }
  if (diffInSeconds < 172800) return "Kemarin";
  return date.toLocaleDateString("id-ID", { day: "numeric", month: "short" });
};

const formatMessageTime = (dateString) => {
  return new Date(dateString).toLocaleTimeString("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
  });
};

export default function ChatPage() {
  const { socket, connected } = useSocket();
  const { user, loading, isAuthenticated } = useAuth();

  const messagesEndRef = useRef(null);
  const typingTimeoutRef = useRef(null);
  const messagesContainerRef = useRef(null);

  // --- State Management ---
  const [rooms, setRooms] = useState([]);
  const [filteredRooms, setFilteredRooms] = useState([]);
  const [selectedRoom, setSelectedRoom] = useState(null);
  const [messages, setMessages] = useState([]);
  const [newMessage, setNewMessage] = useState("");
  const [searchQuery, setSearchQuery] = useState("");

  const [storeList, setStoreList] = useState([]);
  const [filteredStoreList, setFilteredStoreList] = useState([]);
  const [storeSearchQuery, setStoreSearchQuery] = useState("");
  const [showModal, setShowModal] = useState(false);

  const [roomsLoading, setRoomsLoading] = useState(true);
  const [messagesLoading, setMessagesLoading] = useState(false);
  const [storesLoading, setStoresLoading] = useState(false);
  const [hasMore, setHasMore] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);

  const [isTyping, setIsTyping] = useState(false);
  const [typingUser, setTypingUser] = useState(null);
  const [isInitialLoad, setIsInitialLoad] = useState(true);
  const [attachedProduct, setAttachedProduct] = useState(null);

  useEffect(() => {
    if (!loading && !isAuthenticated) {
      window.location.href = "/login.php";
    }
  }, [loading, isAuthenticated]);

  useEffect(() => {
    if (isAuthenticated && user) {
      loadChatRooms();
    }
  }, [isAuthenticated, user]);

  useEffect(() => {
    if (isAuthenticated && user && !roomsLoading) {
      handleURLParameters();
    }
  }, [isAuthenticated, user, roomsLoading]);

  const handleURLParameters = async () => {
    const params = new URLSearchParams(window.location.search);
    const storeId = params.get("storeId");
    const productId = params.get("productId");

    console.log("URL Parameters:", { storeId, productId });

    if (!storeId || user.role !== "BUYER") {
      console.log("Skipping URL handler:", { storeId, role: user.role });
      return;
    }

    if (
      selectedRoom &&
      String(selectedRoom.store_id) === String(storeId) &&
      productId &&
      attachedProduct
    ) {
      console.log("Already handled, skipping");
      return;
    }

    let fetchedProduct = null;
    if (productId) {
      try {
        console.log("Fetching product detail for ID:", productId);

        const productResponse = await phpApi.get(`/products/detail`, {
          params: { id: productId },
        });

        console.log("Full API Response:", productResponse);
        console.log("Response data:", productResponse.data);

        if (productResponse.data && productResponse.data.success) {
          fetchedProduct = productResponse.data.data;
          console.log("Product successfully fetched:", fetchedProduct);

          if (!fetchedProduct || !fetchedProduct.product_id) {
            console.error("Invalid product data structure:", fetchedProduct);
            fetchedProduct = null;
          }
        } else {
          console.error(
            "API returned unsuccessful response:",
            productResponse.data
          );
        }
      } catch (err) {
        console.error("Failed to load product from URL:", err);
        console.error("Error details:", err.response?.data || err.message);
      }
    }

    try {
      const existingRoom = rooms.find(
        (r) => String(r.store_id) === String(storeId)
      );

      if (existingRoom) {
        console.log("Room exists, selecting:", existingRoom);
        setSelectedRoom(existingRoom);
        setMessagesLoading(true);
        setMessages([]);
        setIsTyping(false);
        setHasMore(true);
        setIsInitialLoad(true);

        const updatedRooms = rooms.map((r) => {
          if (
            r.store_id === existingRoom.store_id &&
            r.buyer_id === existingRoom.buyer_id
          ) {
            return { ...r, unread_count: 0 };
          }
          return r;
        });
        setRooms(updatedRooms);
      } else {
        console.log("Room not found, creating new room for store:", storeId);

        const storeResponse = await phpApi.get(`/stores/store-data`, {
          params: { id: storeId },
        });
        const targetStoreData = storeResponse.data.data;

        const tempRoom = {
          store_id: targetStoreData.store_id,
          store_name: targetStoreData.store_name,
          store_logo: targetStoreData.store_logo_path,
          buyer_id: user.user_id,
          buyer_name: user.name,
          unread_count: 0,
          last_message: null,
          last_messaged_at: new Date().toISOString(),
        };

        setSelectedRoom(tempRoom);
        setMessages([]);
        setMessagesLoading(false);
        setRooms((prev) => [tempRoom, ...prev]);
      }

      // Set attachment and clean url
      if (fetchedProduct) {
        console.log("Setting attached product:", fetchedProduct);
        setAttachedProduct(fetchedProduct);

        const newUrl =
          window.location.protocol +
          "//" +
          window.location.host +
          window.location.pathname +
          `?storeId=${storeId}`;
        window.history.replaceState({ path: newUrl }, "", newUrl);
      }
    } catch (error) {
      console.error("Failed to open chat from URL:", error);
      console.error("Error details:", error.response?.data || error.message);
    }
  };

  useEffect(() => {
    const delayDebounceFn = setTimeout(() => {
      if (!searchQuery.trim()) {
        setFilteredRooms(rooms);
      } else {
        const lowerQuery = searchQuery.toLowerCase();
        const filtered = rooms.filter((room) => {
          const name =
            user.role === "BUYER" ? room.store_name : room.buyer_name;
          return name.toLowerCase().includes(lowerQuery);
        });
        setFilteredRooms(filtered);
      }
    }, 300);
    return () => clearTimeout(delayDebounceFn);
  }, [searchQuery, rooms, user]);

  useEffect(() => {
    const delayDebounceFn = setTimeout(() => {
      if (!storeSearchQuery.trim()) {
        setFilteredStoreList(storeList);
      } else {
        const lowerQuery = storeSearchQuery.toLowerCase();
        const filtered = storeList.filter((store) =>
          store.store_name.toLowerCase().includes(lowerQuery)
        );
        setFilteredStoreList(filtered);
      }
    }, 300);
    return () => clearTimeout(delayDebounceFn);
  }, [storeSearchQuery, storeList]);

  const scrollToBottom = () => {
    messagesEndRef.current?.scrollIntoView({ behavior: "smooth" });
  };

  useEffect(() => {
    if (messagesEndRef.current && isInitialLoad && messages.length > 0) {
      scrollToBottom();
      setIsInitialLoad(false);
    }
  }, [messages, isInitialLoad]);

  // -Message scroll logic--
  useEffect(() => {
    const container = messagesContainerRef.current;
    if (!container) return;

    const handleScroll = async () => {
      const { scrollTop } = container;
      if (scrollTop === 0 && hasMore && !loadingMore && messages.length > 0) {
        setLoadingMore(true);
        const oldScrollHeight = container.scrollHeight;

        try {
          const oldestMessageId = messages[0].message_id;
          const response = await nodeApi.get("/chat/messages", {
            params: {
              storeId: selectedRoom.store_id,
              buyerId: selectedRoom.buyer_id,
              beforeId: oldestMessageId,
            },
          });

          const newMessages = response.data.messages;
          if (newMessages.length < 50) {
            setHasMore(false);
          }

          if (newMessages.length > 0) {
            const formattedNew = newMessages.map((m) => ({
              ...m,
              status: "read",
            }));
            setMessages((prev) => [...formattedNew, ...prev]);
            requestAnimationFrame(() => {
              const newScrollHeight = container.scrollHeight;
              container.scrollTop = newScrollHeight - oldScrollHeight;
            });
          }
        } catch (error) {
          console.error("Failed load more:", error);
        } finally {
          setLoadingMore(false);
        }
      }
    };

    container.addEventListener("scroll", handleScroll);
    return () => container.removeEventListener("scroll", handleScroll);
  }, [hasMore, loadingMore, messages, selectedRoom]);

  useEffect(() => {
    if (!socket || !user) return;

    const handleNewMessage = (message) => {
      const isOwnMessage = String(message.sender_id) === String(user.user_id);

      if (!isOwnMessage) {
        socket.emit("chat:delivered", {
          messageId: message.message_id,
          storeId: message.store_id,
          buyerId: message.buyer_id,
        });
      }

      const isCurrentChat =
        selectedRoom &&
        String(selectedRoom.store_id) === String(message.store_id) &&
        String(selectedRoom.buyer_id) === String(message.buyer_id);

      if (isCurrentChat) {
        socket.emit("chat:read", {
          storeId: message.store_id,
          buyerId: message.buyer_id,
        });

        setMessages((prev) => {
          const exists = prev.some((m) => m.message_id === message.message_id);
          if (exists) return prev;
          const initialStatus = isOwnMessage ? "sent" : "read";
          return [...prev, { ...message, status: initialStatus }];
        });

        const container = messagesContainerRef.current;
        if (container) {
          const isAtBottom =
            container.scrollHeight - container.scrollTop <=
            container.clientHeight + 150;

          if (isAtBottom || isOwnMessage) {
            setTimeout(scrollToBottom, 100);
          }
        }

        if (isOwnMessage) {
          setTimeout(() => {
            updateMessageStatus(message.message_id, "delivered");
          }, 1500);
        }
      }

      setRooms((prevRooms) => {
        const roomIndex = prevRooms.findIndex(
          (r) =>
            String(r.store_id) === String(message.store_id) &&
            String(r.buyer_id) === String(message.buyer_id)
        );

        if (roomIndex === -1) {
          loadChatRooms();
          return prevRooms;
        }

        const targetRoom = { ...prevRooms[roomIndex] };
        targetRoom.last_message = message.content;
        targetRoom.last_messaged_at = new Date().toISOString();

        if (!isCurrentChat) {
          targetRoom.unread_count = (Number(targetRoom.unread_count) || 0) + 1;
        } else {
          targetRoom.unread_count = 0;
        }

        const otherRooms = prevRooms.filter((_, idx) => idx !== roomIndex);
        return [targetRoom, ...otherRooms];
      });
    };

    const handleTyping = (data) => {
      if (
        selectedRoom &&
        String(selectedRoom.store_id) === String(data.storeId) &&
        String(selectedRoom.buyer_id) === String(data.buyerId) &&
        String(data.userId) !== String(user.user_id)
      ) {
        setTypingUser(data.name);
        setIsTyping(true);

        const container = messagesContainerRef.current;
        if (
          container &&
          container.scrollHeight - container.scrollTop <=
            container.clientHeight + 100
        ) {
          scrollToBottom();
        }
      }
    };

    const handleStopTyping = () => {
      setIsTyping(false);
      setTypingUser(null);
    };

    if (selectedRoom) {
      socket.emit("chat:join", {
        storeId: selectedRoom.store_id,
        buyerId: selectedRoom.buyer_id,
      });
    }

    socket.on("chat:newMessage", handleNewMessage);
    socket.on("chat:userTyping", handleTyping);
    socket.on("chat:stopTyping", handleStopTyping);
    socket.on("chat:messageStatus", ({ messageId, status }) => {
      if (status === "read") {
        setMessages((prevMessages) =>
          prevMessages.map((msg) => ({ ...msg, status: "read" }))
        );
      }
    });

    socket.on("chat:history", (history) => {
      const formattedHistory = history.map((msg) => {
        const isRead = msg.is_read === true;
        return {
          ...msg,
          status: isRead ? "read" : "delivered",
        };
      });
      setMessages(formattedHistory);
      setMessagesLoading(false);
      setHasMore(history.length === 50);
    });

    return () => {
      if (selectedRoom) {
        socket.emit("chat:leave", {
          storeId: selectedRoom.store_id,
          buyerId: selectedRoom.buyer_id,
        });
      }

      socket.off("chat:history");
      socket.off("chat:newMessage", handleNewMessage);
      socket.off("chat:userTyping", handleTyping);
      socket.off("chat:stopTyping", handleStopTyping);
      socket.off("chat:messageStatus");
    };
  }, [socket, selectedRoom, user]);

  const updateMessageStatus = (messageId, status) => {
    setMessages((prevMessages) =>
      prevMessages.map((msg) =>
        msg.message_id === messageId ? { ...msg, status } : msg
      )
    );
  };

  const loadChatRooms = async () => {
    try {
      const response = await nodeApi.get("/chat/rooms");
      const sortedRooms = response.data.rooms.sort((a, b) => {
        return (
          new Date(b.last_messaged_at || 0) - new Date(a.last_messaged_at || 0)
        );
      });
      setRooms(sortedRooms);
      setFilteredRooms(sortedRooms);
    } catch (error) {
      console.error("Failed load rooms:", error);
    } finally {
      setRoomsLoading(false);
    }
  };

  const handleRoomSelect = (room, keepAttachment = false) => {
    if (
      selectedRoom?.store_id === room.store_id &&
      selectedRoom?.buyer_id === room.buyer_id
    )
      return;

    const updatedRooms = rooms.map((r) => {
      if (r.store_id === room.store_id && r.buyer_id === room.buyer_id) {
        return { ...r, unread_count: 0 };
      }
      return r;
    });
    setRooms(updatedRooms);

    setSelectedRoom(room);
    setMessagesLoading(true);
    setMessages([]);
    setIsTyping(false);
    setHasMore(true);
    setIsInitialLoad(true);

    // Reset attachment when switching room
    // if (!keepAttachment) {
    //   setAttachedProduct(null);
    // }
  };

  const handleOpenNewChat = async () => {
    setShowModal(true);
    setStoresLoading(true);
    setStoreSearchQuery("");
    try {
      const response = await phpApi.get("/stores/list");
      setStoreList(response.data.data);
      setFilteredStoreList(response.data.data);
    } catch (error) {
      console.error("Failed load stores:", error);
    } finally {
      setStoresLoading(false);
    }
  };

  const handleSelectStoreFromModal = (targetStore) => {
    const existingRoom = rooms.find(
      (r) => String(r.store_id) === String(targetStore.store_id)
    );

    if (existingRoom) {
      handleRoomSelect(existingRoom);
    } else {
      const tempRoom = {
        store_id: targetStore.store_id,
        store_name: targetStore.store_name,
        store_logo: targetStore.store_logo_path,
        buyer_id: user.user_id,
        buyer_name: user.name,
        unread_count: 0,
        last_message: null,
        last_messaged_at: new Date().toISOString(),
      };
      setSelectedRoom(tempRoom);
      setMessages([]);
      setMessagesLoading(false);
      setRooms((prev) => [tempRoom, ...prev]);
    }
    setShowModal(false);
  };

  const handleTyping = (e) => {
    setNewMessage(e.target.value);
    if (!socket || !selectedRoom) return;
    if (typingTimeoutRef.current) clearTimeout(typingTimeoutRef.current);

    socket.emit("chat:userTyping", {
      storeId: selectedRoom.store_id,
      buyerId: selectedRoom.buyer_id,
      name: user.name,
      userId: user.user_id,
    });

    typingTimeoutRef.current = setTimeout(() => {
      socket.emit("chat:stopTyping", {
        storeId: selectedRoom.store_id,
        buyerId: selectedRoom.buyer_id,
      });
    }, 3000);
  };

  const sendMessage = (e) => {
    e.preventDefault();
    if ((!newMessage.trim() && !attachedProduct) || !socket || !selectedRoom)
      return;

    if (attachedProduct) {
      sendProductMessage(attachedProduct);
      setAttachedProduct(null);
    }

    if (newMessage.trim()) {
      setTimeout(() => {
        socket.emit("chat:sendMessage", {
          storeId: selectedRoom.store_id,
          buyerId: selectedRoom.buyer_id,
          messageType: "text",
          content: newMessage.trim(),
        });
        setNewMessage("");
      }, 100);
      setNewMessage("");
    }

    socket.emit("chat:stopTyping", {
      storeId: selectedRoom.store_id,
      buyerId: selectedRoom.buyer_id,
    });
  };

  const sendProductMessage = (product) => {
    if (!socket || !selectedRoom) return;

    socket.emit("chat:sendMessage", {
      storeId: selectedRoom.store_id,
      buyerId: selectedRoom.buyer_id,
      messageType: "item_preview",
      content: `Produk: ${product.product_name}`,
      productId: product.product_id,
    });
  };

  if (loading || !isAuthenticated || !user) return null;

  return (
    <div className="chat-page">
      <Navbar />
      <div className="chat-layout">
        <div className="chat-sidebar">
          <div className="sidebar-header">
            <div className="sidebar-header-top">
              <h2>Chat</h2>
              {user.role === "BUYER" && (
                <button className="btn-new-chat" onClick={handleOpenNewChat}>
                  <svg
                    width="18"
                    height="18"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    strokeWidth={2}
                  >
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      d="M12 4v16m8-8H4"
                    />
                  </svg>
                  Chat Baru{" "}
                </button>
              )}
            </div>
            <div className="search-box">
              <input
                type="text"
                placeholder="Cari chat..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
              />
              <span className="search-icon">
                <svg
                  width="16"
                  height="16"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                  />
                </svg>
              </span>
            </div>
          </div>

          <div className="rooms-list-container">
            {roomsLoading ? (
              [1, 2, 3].map((i) => (
                <div key={i} className="room-skeleton">
                  <div className="sk-avatar"></div>
                  <div className="sk-info">
                    <div className="sk-line w-60"></div>
                    <div className="sk-line w-40"></div>
                  </div>
                </div>
              ))
            ) : filteredRooms.length === 0 ? (
              <div className="empty-state-sidebar">
                <p>
                  {searchQuery.trim()
                    ? "Percakapan tidak ditemukan"
                    : "Belum ada percakapan"}
                </p>
              </div>
            ) : (
              filteredRooms.map((room) => {
                const isActive =
                  selectedRoom?.store_id === room.store_id &&
                  selectedRoom?.buyer_id === room.buyer_id;
                const displayName =
                  user.role === "BUYER" ? room.store_name : room.buyer_name;
                const displayAvatar =
                  user.role === "BUYER" ? room.store_logo : room.buyer_avatar;

                return (
                  <div
                    key={`${room.store_id}-${room.buyer_id}`}
                    className={`room-card ${isActive ? "active" : ""}`}
                    onClick={() => handleRoomSelect(room)}
                  >
                    <div className="room-avatar">
                      {displayAvatar ? (
                        <img src={displayAvatar} alt="Avatar" />
                      ) : (
                        <span className="avatar-placeholder">
                          {displayName.charAt(0)}
                        </span>
                      )}
                    </div>
                    <div className="room-info">
                      <div className="room-header-row">
                        <span className="room-name">{displayName}</span>
                        {room.last_messaged_at && (
                          <span className="room-time">
                            {formatRelativeTime(room.last_messaged_at)}
                          </span>
                        )}
                      </div>
                      <div className="room-preview-row">
                        <span className="last-message">
                          {room.last_message
                            ? room.last_message.length > 50
                              ? room.last_message.substring(0, 50) + "..."
                              : room.last_message
                            : "Mulai percakapan..."}
                        </span>
                        {room.unread_count > 0 && (
                          <span className="unread-badge">
                            {room.unread_count}
                          </span>
                        )}
                      </div>
                    </div>
                  </div>
                );
              })
            )}
          </div>
        </div>

        <div className="chat-main">
          {!selectedRoom ? (
            <div className="no-chat-selected">
              <div className="empty-illustration">
                <svg
                  width="100"
                  height="100"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="1"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                >
                  <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
                </svg>
              </div>
              <h3>Halo, {user.name}</h3>
              <p>Pilih percakapan dari daftar atau mulai chat baru</p>
              {user.role === "BUYER" && (
                <button
                  className="btn btn-primary btn-start-chat"
                  onClick={handleOpenNewChat}
                >
                  Mulai Chat Baru
                </button>
              )}
            </div>
          ) : (
            <>
              <div className="chat-header">
                <div className="header-info">
                  <div className="header-avatar">
                    {(
                      user.role === "BUYER"
                        ? selectedRoom.store_logo
                        : selectedRoom.buyer_avatar
                    ) ? (
                      <img
                        src={
                          user.role === "BUYER"
                            ? selectedRoom.store_logo
                            : selectedRoom.buyer_avatar
                        }
                        alt="Avatar"
                      />
                    ) : (
                      <span>
                        {(user.role === "BUYER"
                          ? selectedRoom.store_name
                          : selectedRoom.buyer_name
                        ).charAt(0)}
                      </span>
                    )}
                  </div>
                  <div className="header-text">
                    <h3>
                      {user.role === "BUYER"
                        ? selectedRoom.store_name
                        : selectedRoom.buyer_name}
                    </h3>
                  </div>
                </div>
              </div>

              <div className="messages-area" ref={messagesContainerRef}>
                {messagesLoading ? (
                  <div className="loading-spinner-container">
                    <div className="loading-spinner"></div>
                  </div>
                ) : (
                  <>
                    {loadingMore && (
                      <div
                        className="loading-more-spinner"
                        style={{ textAlign: "center", padding: "10px" }}
                      >
                        <small>Memuat pesan lama...</small>
                      </div>
                    )}
                    {messages.length === 0 && (
                      <div className="start-conversation-notice">
                        <p>
                          Mulai percakapan dengan{" "}
                          {user.role === "BUYER"
                            ? selectedRoom.store_name
                            : selectedRoom.buyer_name}
                        </p>
                      </div>
                    )}

                    {messages.map((msg, index) => {
                      const isOwn =
                        String(msg.sender_id) === String(user.user_id);
                      return (
                        <div
                          key={msg.message_id || index}
                          className={`message-row ${isOwn ? "own" : "other"}`}
                        >
                          <div className="message-bubble">
                            {msg.message_type === "item_preview" &&
                            msg.product_id ? (
                              <ProductMessage
                                product={{
                                  product_id: msg.product_id,
                                  product_name: msg.product_name,
                                  main_image_path: msg.main_image_path,
                                  price: msg.price,
                                  stock: msg.stock || 0,
                                }}
                              />
                            ) : (
                              <p>{msg.content}</p>
                            )}
                            <div className="message-meta">
                              <span className="time">
                                {formatMessageTime(
                                  msg.created_at || new Date()
                                )}
                              </span>
                              {isOwn && (
                                <span
                                  className={`status-tick ${
                                    msg.status === "read" ? "read" : ""
                                  }`}
                                >
                                  {msg.status === "read" ||
                                  msg.status === "delivered"
                                    ? "✔✔"
                                    : "✔"}
                                </span>
                              )}
                            </div>
                          </div>
                        </div>
                      );
                    })}

                    {isTyping && (
                      <div className="message-row other typing-indicator-row">
                        <div className="typing-bubble">
                          <div className="dot"></div>
                          <div className="dot"></div>
                          <div className="dot"></div>
                        </div>
                        <span className="typing-text">
                          {typingUser} sedang mengetik...
                        </span>
                      </div>
                    )}
                    <div ref={messagesEndRef} />
                  </>
                )}
              </div>

              <div className="chat-input-area">
                {attachedProduct && (
                  <ProductAttachment
                    product={attachedProduct}
                    onClose={() => setAttachedProduct(null)}
                  />
                )}
                <form onSubmit={sendMessage}>
                  <input
                    type="text"
                    value={newMessage}
                    onChange={handleTyping}
                    placeholder="Tulis pesan..."
                    disabled={!connected}
                  />
                  <button
                    type="submit"
                    className="btn-send"
                    disabled={!newMessage.trim() || !connected}
                  >
                    <svg
                      viewBox="0 0 24 24"
                      width="20"
                      height="20"
                      fill="currentColor"
                    >
                      <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z" />
                    </svg>
                  </button>
                </form>
              </div>
            </>
          )}
        </div>
      </div>

      {showModal && (
        <div className="modal active" onClick={() => setShowModal(false)}>
          <div
            className="modal-content store-select-modal"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="modal-header">
              <h3>Mulai Chat Baru</h3>
              <button className="btn-close" onClick={() => setShowModal(false)}>
                &times;
              </button>
            </div>
            <div className="modal-search">
              <input
                type="text"
                placeholder="Cari toko..."
                value={storeSearchQuery}
                onChange={(e) => setStoreSearchQuery(e.target.value)}
              />
            </div>
            <div className="modal-body-scroll">
              {storesLoading ? (
                <div className="loader-center">
                  <div className="loading-spinner"></div>
                </div>
              ) : filteredStoreList.length === 0 ? (
                <p className="text-muted text-center py-4">
                  Toko tidak ditemukan
                </p>
              ) : (
                filteredStoreList.map((store) => (
                  <div
                    key={store.store_id}
                    className="store-item-row"
                    onClick={() => handleSelectStoreFromModal(store)}
                  >
                    <div className="store-avatar-small">
                      {store.store_logo_path ? (
                        <img
                          src={store.store_logo_path}
                          alt={store.store_name}
                        />
                      ) : (
                        <span>{store.store_name.charAt(0)}</span>
                      )}
                    </div>
                    <div className="store-info">
                      <h4>{store.store_name}</h4>
                      <p>{store.store_description || "Tidak ada deskripsi"}</p>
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
