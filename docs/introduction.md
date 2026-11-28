# Introduction

An **owner** (a user of your application) creates an **event**: a date, a price, a deposit, a capacity and a location. While it is a **draft**, only the owner sees it. Once **published**, anyone but the owner can book a spot.

A **booking** starts **pending**. The participant pays the **deposit**: the package starts a **payment** through your payment provider, your application reports its outcome, and once it succeeded the booking becomes **active**. The rest of the price is paid on site. An event that asks no deposit activates bookings straight away. A pending booking that stays unpaid expires and gives its spot back.

A participant can **cancel**: before the event's **cancellation window** the deposit is refunded, inside it the deposit is kept. The owner can cancel any booking or **close** the whole event, and then everything paid is refunded. The package records the **refund due**, hands it back through your payment provider and tells your application through domain events.

When the event's day is over, it is **done**, and so are its active bookings.

The exact meaning of every term lives in [GLOSSARY.md](../GLOSSARY.md).
