package com.toeicdictation.config;

import com.zaxxer.hikari.HikariConfig;
import com.zaxxer.hikari.HikariDataSource;
import org.springframework.beans.factory.annotation.Value;
import org.springframework.context.annotation.Bean;
import org.springframework.context.annotation.Configuration;

import javax.sql.DataSource;
import java.io.IOException;
import java.net.URI;
import java.net.URLDecoder;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.util.Collections;
import java.util.HashMap;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

@Configuration
public class AppEnvConfig {

    private final Map<String, String> dotEnvMap = new HashMap<>();
    private final Path workspacePath;
    private Map<String, String> connectionInfo = new LinkedHashMap<>();

    public AppEnvConfig(@Value("${app.workspace-dir:..}") String workspaceDir) {
        Path base = Paths.get(workspaceDir).toAbsolutePath().normalize();
        this.workspacePath = base;
        loadDotEnv(Paths.get(".env").toAbsolutePath().normalize());
        loadDotEnv(base.resolve(".env"));
    }

    private void loadDotEnv(Path envFile) {
        if (!Files.isRegularFile(envFile)) {
            return;
        }
        try {
            List<String> lines = Files.readAllLines(envFile, StandardCharsets.UTF_8);
            for (String line : lines) {
                String trimmed = line.trim();
                if (trimmed.isEmpty() || trimmed.startsWith("#")) {
                    continue;
                }
                int eq = trimmed.indexOf('=');
                if (eq <= 0) {
                    continue;
                }
                String key = trimmed.substring(0, eq).trim();
                String val = trimmed.substring(eq + 1).trim();
                if (val.length() >= 2 && ((val.startsWith("\"") && val.endsWith("\""))
                        || (val.startsWith("'") && val.endsWith("'")))) {
                    val = val.substring(1, val.length() - 1);
                }
                if (!key.isEmpty() && !val.isEmpty()) {
                    dotEnvMap.putIfAbsent(key, val);
                }
            }
        } catch (IOException ignored) {
        }
    }

    public String getEnv(String key, String defaultValue) {
        String sys = System.getenv(key);
        if (sys != null && !sys.isBlank()) {
            return sys.trim();
        }
        String prop = System.getProperty(key);
        if (prop != null && !prop.isBlank()) {
            return prop.trim();
        }
        String fromFile = dotEnvMap.get(key);
        if (fromFile != null && !fromFile.isBlank()) {
            return fromFile.trim();
        }
        return defaultValue;
    }

    public String getEnv(String key) {
        return getEnv(key, null);
    }

    public Path getWorkspacePath() {
        return workspacePath;
    }

    public Path resolveDataFile(String relativePath) {
        Path inWorkspace = workspacePath.resolve(relativePath).normalize();
        if (Files.exists(inWorkspace)) {
            return inWorkspace;
        }
        return Paths.get(relativePath).toAbsolutePath().normalize();
    }

    public Map<String, String> getConnectionInfo() {
        return Collections.unmodifiableMap(connectionInfo);
    }

    @Bean
    public DataSource dataSource() {
        String host = firstNonBlank(getEnv("MYSQLHOST"), getEnv("MYSQL_HOST"), getEnv("DB_HOST"));
        String port = firstNonBlank(getEnv("MYSQLPORT"), getEnv("MYSQL_PORT"), getEnv("DB_PORT"));
        String dbName = firstNonBlank(getEnv("MYSQLDATABASE"), getEnv("MYSQL_DATABASE"), getEnv("DB_NAME"));
        String user = firstNonBlank(getEnv("MYSQLUSER"), getEnv("MYSQL_USER"), getEnv("DB_USER"));
        String pass = getEnv("MYSQLPASSWORD");
        if (pass == null || pass.isEmpty()) {
            pass = firstNonBlank(getEnv("MYSQL_PASSWORD"), getEnv("MYSQL_ROOT_PASSWORD"), getEnv("DB_PASS"));
        }

        String mysqlUrl = firstNonBlank(
                getEnv("MYSQL_URL"),
                getEnv("MYSQL_PUBLIC_URL"),
                getEnv("DATABASE_URL"),
                getEnv("MYSQL_PRIVATE_URL")
        );

        if (mysqlUrl != null && mysqlUrl.startsWith("mysql://")) {
            try {
                URI uri = URI.create(mysqlUrl);
                if (uri.getHost() != null && !uri.getHost().isBlank()) {
                    host = uri.getHost();
                }
                if (uri.getPort() > 0) {
                    port = String.valueOf(uri.getPort());
                }
                if (uri.getUserInfo() != null) {
                    String[] ui = uri.getUserInfo().split(":", 2);
                    if (ui.length >= 1 && !ui[0].isEmpty()) {
                        user = URLDecoder.decode(ui[0], StandardCharsets.UTF_8);
                    }
                    if (ui.length == 2) {
                        pass = URLDecoder.decode(ui[1], StandardCharsets.UTF_8);
                    }
                }
                if (uri.getPath() != null && uri.getPath().length() > 1) {
                    dbName = uri.getPath().substring(1);
                }
            } catch (Exception ignored) {
            }
        }

        if (host == null || host.isBlank()) host = "127.0.0.1";
        if (port == null || port.isBlank()) port = "3306";
        if (dbName == null || dbName.isBlank()) dbName = "dictaflow";
        if (user == null || user.isBlank()) user = "root";
        if (pass == null) pass = "";

        Map<String, String> info = new LinkedHashMap<>();
        info.put("driver", "mysql");
        info.put("host", host);
        info.put("port", port);
        info.put("database", dbName);
        info.put("user", user);
        this.connectionInfo = info;

        String jdbcUrl = "jdbc:mysql://" + host + ":" + port + "/" + dbName
                + "?useUnicode=true&characterEncoding=UTF-8&serverTimezone=Asia/Ho_Chi_Minh"
                + "&createDatabaseIfNotExist=true&allowPublicKeyRetrieval=true&useSSL=false&allowMultiQueries=true";

        HikariConfig config = new HikariConfig();
        config.setJdbcUrl(jdbcUrl);
        config.setUsername(user);
        config.setPassword(pass);
        config.setDriverClassName("com.mysql.cj.jdbc.Driver");
        config.setMaximumPoolSize(10);
        config.setMinimumIdle(2);
        config.setConnectionTimeout(10000);
        config.setPoolName("DictaFlowHikariPool");
        return new HikariDataSource(config);
    }

    private String firstNonBlank(String... values) {
        for (String v : values) {
            if (v != null && !v.isBlank()) {
                return v.trim();
            }
        }
        return null;
    }
}
