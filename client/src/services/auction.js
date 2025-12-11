import { phpApi } from "./api";

export const auctionService = {
  // Get list of auctions
  getAuctionList: async (params = {}) => {
    const response = await phpApi.get("/auctions/list", { params });
    return response.data;
  },
};
