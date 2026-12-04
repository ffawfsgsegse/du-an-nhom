// Giá trị gốc được đối chiếu khi nâng cấp dữ liệu mẫu đã lưu trong trình duyệt.
export const legacyProductNames: Readonly<Record<string, string>> = {
  'P-1': "Geometric Planter",
  'P-2': "Modular Cable Organizer",
  'P-3': "Articulated Dragon",
  'P-4': "Adjustable Phone Stand",
  'P-5': "Hex Display Stand",
  'P-6': "Precision Grip Jig",
  'P-7': "Wave Desk Tray",
  'P-8': "Wall-Mounted Headphone Hook",
  'P-9': "Ripple Vase",
  'P-10': "Console Controller Dock",
  'P-11': "Magnetic Bit Holder",
  'P-12': "Parametric Bookend",
  'P-13': "Miniature Moon Set",
  'P-14': "Stackable Parts Bin",
  'P-15': "Card Display Frame",
  'P-16': "Holiday Ornament Kit",
  'P-17': "Pen and Stylus Dock",
  'P-18': "Monitor Cable Guide",
}

export const legacyCategoryText: Readonly<Record<string, { name: string; description: string }>> = {
  home: { name: "Home & Decor", description: "Everyday objects and decorative prints." },
  accessories: { name: "Desk Accessories", description: "Tools for a tidier workspace." },
  collectibles: { name: "Collectibles", description: "Articulated models and figurines." },
  electronics: { name: "Tech Accessories", description: "Stands, mounts, and cases." },
  tools: { name: "Tools & Fixtures", description: "Jigs and hardware for makers." },
  seasonal: { name: "Seasonal", description: "Limited-run holiday prints." },
}

export const legacyThreadSubjects: Readonly<Record<string, string>> = {
  'T-1': "Custom planter color",
  'T-2': "Question about my order",
  'T-3': "Bulk order inquiry",
}

export const legacyMessageBodies: Readonly<Record<string, string>> = {
  'M-1': "Hi! I received my planter and love the texture. Can I order a second one in sage green?",
  'M-2': "Hello, can you confirm the expected ship date for my cable organizers?",
  'M-3': "I’m interested in 25 phone stands for an upcoming maker event. Is that possible?",
  'M-4': "Yes. Tell us your event date and preferred color so we can plan the print run.",
}
