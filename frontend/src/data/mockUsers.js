// TEMPORARY MOCK DATA (Phase 1)
// These fake users stand in for the real logged-in user until the backend
// login is connected. Nothing here is real account data.

export const MOCK_USERS = {
  seeker: {
    id: "mock-seeker-1",
    username: "test1",
    email: "test1@example.com",
    firstName: "test",
    lastName: "1",
    contactNo: "",
    sex: "Female",
    role: "seeker", // "seeker" | "keeper"
    isVerified: true,
    hasUploadedDocument: true,
    // Only meaningful for keepers. Later this will be worked out from the
    // keeper's posted listings (a listing with purpose "Sharer").
    hasSharerListing: false,
  },

  // A Seeker whose COR is still waiting for admin review (to test locked features).
  seekerUnverified: {
    id: "mock-seeker-2",
    username: "newseeker",
    email: "newseeker@example.com",
    firstName: "new",
    lastName: "seeker",
    contactNo: "09123456789",
    sex: "Female",
    role: "seeker",
    isVerified: false,
    hasUploadedDocument: true,
    hasSharerListing: false,
  },

  keeperLessor: {
    id: "mock-keeper-lessor-1",
    username: "lessortester",
    email: "lessortester@example.com",
    firstName: "lessor",
    lastName: "tester",
    contactNo: "09123456780",
    sex: "Female",
    role: "keeper",
    isVerified: true,
    hasUploadedDocument: true,
    hasSharerListing: false,
  },

  keeperLessorUnverified: {
    id: "mock-keeper-lessor-2",
    username: "newlessor",
    email: "newlessor@example.com",
    firstName: "new",
    lastName: "lessor",
    contactNo: "09123456783",
    sex: "Female",
    role: "keeper",
    isVerified: false, // valid ID not approved yet
    hasSharerListing: false,
  },

  keeperSharer: {
    id: "mock-keeper-sharer-1",
    username: "keepertester",
    email: "keepertester@example.com",
    firstName: "keeper",
    lastName: "tester",
    contactNo: "09123456781",
    sex: "Female",
    role: "keeper",
    isVerified: true,
    hasUploadedDocument: true,
    hasSharerListing: true,
  },
};

export const DEFAULT_MOCK_USER_KEY = "seeker";

// Labels shown in the temporary dev role switcher.
export const MOCK_USER_OPTIONS = [
  { key: "seeker", label: "Seeker" },
  { key: "seekerUnverified", label: "Seeker (not verified yet)" },
  { key: "keeperLessor", label: "Keeper (Lessor only)" },
  { key: "keeperSharer", label: "Keeper (has Sharer listing)" },
];
