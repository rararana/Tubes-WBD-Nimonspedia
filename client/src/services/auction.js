import { phpApi } from "./api";

export const auctionService = {
  // Get list of auctions
  getAuctionList: async (params = {}) => {
    const response = await phpApi.get("/auctions/list", { params });
    return response.data;
  },

  // Get auction details
  getAuctionDetails: async (auctionId) => {
    const response = await phpApi.get(`/auctions/${auctionId}`);
    return response.data;
  },

  // Place bid on auction
  placeBid: async (auctionId, bidAmount) => {
    const response = await phpApi.post(`/auctions/${auctionId}/bid`, { bid_amount: bidAmount });
    return response.data;
  },

  // Get auction bid history
  getBidHistory: async (auctionId) => {
    const response = await phpApi.get(`/auctions/${auctionId}/bids`);
    return response.data;
  },
};
