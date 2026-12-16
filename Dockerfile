# Stage 1: Build Spring Boot JAR with Maven
FROM maven:3.9.9-eclipse-temurin-17 AS build
WORKDIR /build
COPY spring-app/pom.xml .
RUN mvn dependency:go-offline -B
COPY spring-app/src ./src
RUN mvn clean package -DskipTests -B

# Stage 2: Lightweight JRE runtime
FROM eclipse-temurin:17-jre
WORKDIR /app

# Copy compiled JAR
COPY --from=build /build/target/toeic-dictation-spring-1.0.0.jar /app/app.jar

# Copy data & audio assets from repository root
COPY data /app/data
COPY AUDIO /app/AUDIO
COPY AUDIO_CLIPS /app/AUDIO_CLIPS

ENV APP_WORKSPACE_DIR=/app
ENV TZ=Asia/Ho_Chi_Minh

EXPOSE 8000
ENTRYPOINT ["sh", "-c", "java -XX:+UseContainerSupport -XX:MaxRAMPercentage=75.0 -jar /app/app.jar --server.port=${PORT:-8000}"]
