# Product Hub for Multi-Role Accounts

Accounts may hold Roles across both Clinical Assessment and Course (for example Admin + Learner). Sending every login to a single Role’s home by fixed priority made Course work hard to find and put Admin “CE courses” next to Learner “Courses” in the top nav. The portal now uses a Product Hub when an Account can enter more than one product, and a short clinical Role chooser when Clinical Assessment itself has more than one destination. Single-product Accounts skip the hub.

**Considered options:** always prefer Admin (previous behavior); last-used product cookie; always show the hub even for one product.

**Consequences:** Login and Dashboard resolve through product membership first, then Role destinations. Course quiz setup lives under Admin Manage courses, not a second top-nav Courses entry. Changing this later means re-teaching multi-role staff where “home” is.
