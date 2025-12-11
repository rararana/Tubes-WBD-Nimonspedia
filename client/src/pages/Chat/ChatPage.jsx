import { useState, useEffect, useRef } from "react";
import { useSocket } from "../../context/SocketContext";
import { useAuth } from "../../context/AuthContext";
import { nodeApi, phpApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./ChatPage.css";
import ProductAttachment from "../../components/common/ProductAttachment";
import ProductMessage from "../../components/common/ProductMessage";
import ImageAttachment from "../../components/common/ImageAttachment";
import ImageMessage from "../../components/common/ImageMessage";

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
  const fileInputRef = useRef(null);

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
  const [attachedImage, setAttachedImage] = useState(null);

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
        setAttachedImage(null);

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
    if (isInitialLoad && messages.length > 0) {
      setTimeout(() => {
        messagesEndRef.current?.scrollIntoView({ behavior: "instant" });
        setIsInitialLoad(false);
      }, 200);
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
        targetRoom.last_message =
          message.preview_content || message.content || "";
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

    const handleRoomUpdate = (data) => {
      const { storeId, buyerId, lastMessage, lastMessagedAt, incrementUnread } =
        data;

      setRooms((prevRooms) => {
        const roomIndex = prevRooms.findIndex(
          (r) =>
            String(r.store_id) === String(storeId) &&
            String(r.buyer_id) === String(buyerId)
        );

        if (roomIndex === -1) {
          loadChatRooms();
          return prevRooms;
        }

        const targetRoom = { ...prevRooms[roomIndex] };
        targetRoom.last_message = lastMessage;
        targetRoom.last_messaged_at = lastMessagedAt;

        const isCurrentChat =
          selectedRoom &&
          String(selectedRoom.store_id) === String(storeId) &&
          String(selectedRoom.buyer_id) === String(buyerId);

        if (incrementUnread && !isCurrentChat) {
          targetRoom.unread_count = (Number(targetRoom.unread_count) || 0) + 1;
        } else if (isCurrentChat) {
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
    socket.on("chat:roomUpdate", handleRoomUpdate);
    socket.on("chat:userTyping", handleTyping);
    socket.on("chat:stopTyping", handleStopTyping);
    socket.on("chat:messageStatus", ({ messageId, status }) => {
      if (status === "read") {
        setMessages((prevMessages) =>
          prevMessages.map((message) => ({ ...message, status: "read" }))
        );
      }
    });
    socket.on("chat:history", (history) => {
      const formattedHistory = history.map((message) => {
        const isRead = message.is_read === true;
        return {
          ...message,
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
      socket.off("chat:roomUpdate", handleRoomUpdate);
      socket.off("chat:userTyping", handleTyping);
      socket.off("chat:stopTyping", handleStopTyping);
      socket.off("chat:messageStatus");
    };
  }, [socket, selectedRoom, user]);

  const updateMessageStatus = (messageId, status) => {
    setMessages((prevMessages) =>
      prevMessages.map((message) =>
        message.message_id === messageId ? { ...message, status } : message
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
    setAttachedImage(null);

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

  const handleFileClick = () => {
    fileInputRef.current?.click();
  };

  const handleFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
      if (!file.type.startsWith("image/")) {
        alert("Mohon pilih file gambar.");
        return;
      }
      if (file.size > 15 * 1024 * 1024) {
        alert("Ukuran file maksimal 15MB.");
        return;
      }
      setAttachedImage(file);
      setAttachedProduct(null);
    }
    e.target.value = null;
  };

  const fileToBase64 = (file) => {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.readAsDataURL(file);
      reader.onload = () => resolve(reader.result);
      reader.onerror = (error) => reject(error);
    });
  };

  const uploadImage = async (file) => {
    try {
      const base64String = await fileToBase64(file);
      const payload = {
        image: base64String,
        fileName: file.name,
      };

      const response = await nodeApi.post("/chat/upload", payload);
      return response.data.path;
    } catch (error) {
      console.error("Upload failed", error);
      alert("Gagal mengupload gambar");
      return null;
    }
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

  const sendMessage = async (e) => {
    e.preventDefault();
    if (
      (!newMessage.trim() && !attachedProduct && !attachedImage) ||
      !socket ||
      !selectedRoom
    )
      return;

    if (attachedProduct) {
      sendProductMessage(attachedProduct);
      setAttachedProduct(null);
    }

    if (attachedImage) {
      const imagePath = await uploadImage(attachedImage);
      if (imagePath) {
        socket.emit("chat:sendMessage", {
          storeId: selectedRoom.store_id,
          buyerId: selectedRoom.buyer_id,
          messageType: "image",
          content: imagePath,
        });
      }
      setAttachedImage(null);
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

                    {messages.map((message, index) => {
                      const isOwn =
                        String(message.sender_id) === String(user.user_id);
                      return (
                        <div
                          key={message.message_id || index}
                          className={`message-row ${isOwn ? "own" : "other"}`}
                        >
                          <div className="message-bubble">
                            {message.message_type === "image" ? (
                              <ImageMessage
                                imagePath={message.content}
                                isOwn={isOwn}
                              />
                            ) : message.message_type === "item_preview" &&
                              message.product_id ? (
                              <ProductMessage
                                product={{
                                  product_id: message.product_id,
                                  product_name: message.product_name,
                                  main_image_path: message.main_image_path,
                                  price: message.price,
                                  stock: message.stock || 0,
                                }}
                                role={user.role}
                              />
                            ) : (
                              <p>{message.content}</p>
                            )}
                            <div className="message-meta">
                              <span className="time">
                                {formatMessageTime(
                                  message.created_at || new Date()
                                )}
                              </span>
                              {isOwn && (
                                <span
                                  className={`status-tick ${
                                    message.status === "read" ? "read" : ""
                                  }`}
                                >
                                  {message.status === "read" ||
                                  message.status === "delivered"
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

                {attachedImage && (
                  <ImageAttachment
                    imageFile={attachedImage}
                    onClose={() => {
                      setAttachedImage(null);
                      if (fileInputRef.current) fileInputRef.current.value = "";
                    }}
                  />
                )}

                <form onSubmit={sendMessage}>
                  <input
                    type="file"
                    ref={fileInputRef}
                    onChange={handleFileChange}
                    accept="image/*"
                    style={{ display: "none" }}
                  />
                  <button
                    type="button"
                    className="btn-attach"
                    onClick={handleFileClick}
                    style={{
                      background: "none",
                      border: "none",
                      cursor: "pointer",
                      color: "#666",
                      marginRight: "8px",
                    }}
                    title="Kirim Gambar"
                  >
                    <svg
                      width="24"
                      height="24"
                      viewBox="0 0 24 24"
                      fill="none"
                      stroke="currentColor"
                      strokeWidth="2"
                    >
                      <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                      />
                    </svg>
                  </button>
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
                    disabled={
                      (!newMessage.trim() &&
                        !attachedProduct &&
                        !attachedImage) ||
                      !connected
                    }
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
